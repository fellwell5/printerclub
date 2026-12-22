#!/usr/bin/env python3
"""Fetches prints from printerclub and puts them on paper, without device.li.

    python3 printerclub_printer.py --server https://printerclub.example --printer escpos

On the first start the printer prints a code. Enter it on the website under "Add printer".
Needs Python 3.9 or newer and Pillow.
"""
import argparse
import io
import json
import os
import select
import sys
import threading
import time
import urllib.error
import urllib.request

from PIL import Image, ImageOps

WIDTH = 384
POLL_SECONDS = 5
RETRY_SECONDS = 10


def log(message):
    print(message, flush=True)


def bitmap(png, rotate=False):
    """Rows of 48 bytes, a set bit is a black dot."""
    image = Image.open(io.BytesIO(png)).convert("L")
    if image.width != WIDTH:
        image = image.resize((WIDTH, max(1, round(image.height * WIDTH / image.width))))
    if rotate:
        image = image.transpose(Image.Transpose.ROTATE_180)
    return ImageOps.invert(image).point(lambda grey: 255 if grey > 127 else 0).convert("1", dither=Image.Dither.NONE).tobytes()


class EscPos:
    """Most small receipt printers with USB. Linux shows them as /dev/usb/lp0."""

    ROWS = 128  # Small printers have little memory, so send the picture in strips

    def __init__(self, options):
        self.path = options.device

    def ready(self):
        return os.path.exists(self.path)

    def print(self, bits):
        row = WIDTH // 8
        with open(self.path, "wb", buffering=0) as printer:
            self.write(printer, b"\x1b@")
            for start in range(0, len(bits), row * self.ROWS):
                strip = bits[start:start + row * self.ROWS]
                rows = len(strip) // row
                self.write(printer, b"\x1dv0\x00" + bytes([row, 0, rows % 256, rows // 256]) + strip)
            self.write(printer, b"\x1bd\x04")

    @staticmethod
    def write(printer, data):
        data = memoryview(data)
        while data:
            data = data[printer.write(data):]


class Paperang:
    """Paperang over Bluetooth, uses https://github.com/tinyprinter/python-paperang"""

    def __init__(self, options):
        if not options.address:
            sys.exit("--address is missing: the Bluetooth address of the Paperang")
        sys.path.insert(0, os.path.expanduser(options.paperang_path))
        import hardware  # from python-paperang
        self.hardware = hardware
        self.address = options.address
        self.connection = None

    def ready(self):
        if self.connection and self.alive():
            return True
        self.close()
        try:
            connection = self.hardware.Paperang(self.address)
        except Exception as err:  # The library raises all kinds of errors when the printer is off
            if not isinstance(err, IndexError):
                log("No connection: %r" % err)
            return False
        self.connection = connection if connection.connected else None
        return self.connection is not None

    def alive(self):
        """Notices a lost connection without keeping the printer awake."""
        try:
            readable, _, _ = select.select([self.connection.sock.fileno()], [], [], 0)
            return not readable or bool(self.connection.sock.recv(1024))
        except Exception:
            return False

    def close(self):
        if self.connection:
            self.connection.disconnect()
            self.connection = None

    def print(self, bits):
        try:
            self.connection.sendImageToBt(bits)
        except Exception:
            self.close()
            raise


class Folder:
    """Saves the prints as pictures, to try everything without a printer."""

    def __init__(self, options):
        self.path = options.device
        os.makedirs(self.path, exist_ok=True)

    def ready(self):
        return True

    def print(self, bits):
        image = ImageOps.invert(Image.frombytes("1", (WIDTH, len(bits) * 8 // WIDTH), bits).convert("L"))
        image.save(os.path.join(self.path, "%d.png" % time.time_ns()))


class Buttons:
    """Up to two buttons between a GPIO pin and ground. What they print is set on the website."""

    def __init__(self, pins):
        self.pressed = threading.Event()
        self.waiting = set()
        self.buttons = []
        if pins:
            from gpiozero import Button  # Part of Raspberry Pi OS
            for number, pin in enumerate(pins, 1):
                button = Button(pin, bounce_time=0.05)
                button.when_pressed = lambda number=number: self.press(number)
                self.buttons.append(button)

    def press(self, number):
        self.waiting.add(number)
        self.pressed.set()

    def wait(self, seconds):
        """Sleeps, but wakes up as soon as somebody presses a button."""
        self.pressed.wait(seconds)

    def take(self):
        self.pressed.clear()
        numbers = sorted(self.waiting)
        self.waiting.difference_update(numbers)
        return numbers


def pin_list(text):
    pins = [int(pin) for pin in text.split(",")]
    if len(pins) > 2:
        raise argparse.ArgumentTypeError("at most two buttons")
    return pins


PRINTERS = {"escpos": EscPos, "paperang": Paperang, "folder": Folder}


class Server:
    def __init__(self, address, state_file, model, language):
        self.address = address.rstrip("/")
        self.state_file = os.path.expanduser(state_file)
        self.model = model
        self.language = language
        try:
            with open(self.state_file) as file:
                self.state = json.load(file)
        except FileNotFoundError:
            self.state = {}
        if self.state.get("server") != self.address:
            self.state = {"server": self.address}

    def save(self):
        """The secret of the printer is in this file, so only its user may read it."""
        os.makedirs(os.path.dirname(os.path.abspath(self.state_file)), exist_ok=True)
        new = self.state_file + ".new"
        with open(os.open(new, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600), "w") as file:
            json.dump(self.state, file)
            file.flush()
            os.fsync(file.fileno())
        os.replace(new, self.state_file)

    def request(self, path, data=None):
        headers = {"Accept": "application/json", "User-Agent": "printerclub-printer"}
        if "token" in self.state:
            headers["X-Device-Token"] = self.state["token"]
        if data is not None:
            data = json.dumps(data).encode()
            headers["Content-Type"] = "application/json"
        request = urllib.request.Request(self.address + "/api/device" + path, data, headers)
        with urllib.request.urlopen(request, timeout=30) as response:
            return response.status, response.headers, response.read()

    def register(self):
        _, _, body = self.request("", {"model": self.model, "language": self.language})
        self.state = {"server": self.address, "token": json.loads(body)["token"]}
        self.save()
        log("Registered, the code for the website is printed next")

    def next(self):
        """Number and picture of the next print, or None."""
        status, headers, body = self.request("/next")
        return (int(headers["X-Job-Id"]), body) if status == 200 else None

    def report(self, job, printed):
        self.request("/jobs/%d" % job, {"printed": printed})

    def button(self, number):
        _, _, body = self.request("/button", {"button": number})
        log("Button %d: %s" % (number, "print is on its way" if json.loads(body)["printed"] else "nothing to print"))


def work(server, printer, rotate):
    """One round. Returns True when there may be more to print."""
    if "token" not in server.state:
        server.register()
    try:
        job = server.next()
    except urllib.error.HTTPError as err:
        if err.code != 401:
            raise
        log("The website does not know this printer any more")
        server.state.pop("token")
        server.register()
        return True
    if job is None:
        return False
    number, png = job
    # The report got lost last time: it is on paper already, so only report it again
    if server.state.get("printed") != number:
        try:
            printer.print(bitmap(png, rotate))
        except Exception as err:
            log("Print %d failed: %r" % (number, err))
            server.report(number, False)
            time.sleep(RETRY_SECONDS)
            return True
        server.state["printed"] = number
        server.save()
        log("Print %d done" % number)
    server.report(number, True)
    return True


def main():
    parser = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    parser.add_argument("--server", required=True, help="address of your printerclub, for example https://printerclub.example")
    parser.add_argument("--printer", required=True, choices=sorted(PRINTERS))
    parser.add_argument("--device", default="/dev/usb/lp0", help="escpos: device file, folder: where to save (default %(default)s)")
    parser.add_argument("--address", help="paperang: Bluetooth address")
    parser.add_argument("--paperang-path", default="~/python-paperang", help="paperang: folder of python-paperang (default %(default)s)")
    parser.add_argument("--state", default="~/.config/printerclub/printer.json", help="file for the secret of this printer (default %(default)s)")
    parser.add_argument("--language", default="en", choices=["en", "de"], help="language of the first print")
    parser.add_argument("--no-rotate", action="store_true", help="for printers where the paper comes out at the top")
    parser.add_argument("--buttons", type=pin_list, metavar="PIN,PIN", help="GPIO numbers of one or two buttons, for example 17,27")
    parser.add_argument("--once", action="store_true", help="print what is waiting and stop")
    options = parser.parse_args()

    if not options.server.startswith("https://") and not options.server.startswith(("http://localhost", "http://127.0.0.1")):
        log("Warning: without https others in your network can read your prints")
    printer = PRINTERS[options.printer](options)
    server = Server(options.server, options.state, options.printer, options.language)

    # Paper that hangs down at the front can only be read when the end of the print comes out first
    rotate = not options.no_rotate and options.printer != "folder"

    buttons = Buttons(options.buttons)
    waiting = None
    while True:
        wait = POLL_SECONDS
        # Only ask while the printer is on. This way the website shows it as offline and keeps the prints.
        if printer.ready():
            if waiting is not False:
                log("Printer ready")
                waiting = False
            try:
                for number in buttons.take():
                    if "token" in server.state:
                        server.button(number)
                while work(server, printer, rotate) and printer.ready():
                    pass
            except (OSError, ValueError) as err:  # No network or no valid answer
                log("Server: %s" % err)
                wait = 30
        else:
            if waiting is not True:
                log("Waiting for the printer ...")
                waiting = True
            buttons.take()  # Nobody wants a print hours after pressing
            wait = RETRY_SECONDS
        if options.once:
            break
        buttons.wait(wait)


if __name__ == "__main__":
    try:
        main()
    except KeyboardInterrupt:
        pass
