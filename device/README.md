# Direct connection

`printerclub_printer.py` runs on a Raspberry Pi (or any other Linux computer) next to the printer. It asks printerclub for new prints every
five seconds and puts them on paper. No ports have to be opened. device.li is not needed, but stays a second way that works just as well.

| Printer | Option | State |
|---|---|---|
| Receipt printers with ESC/POS over USB, 384 dots per line | `--printer escpos` | untested with a real printer |
| Paperang over Bluetooth | `--printer paperang --address <address>` | works |
| None, saves pictures | `--printer folder --device <folder>` | works |

## Install

1. `sudo apt install git python3-pil`
2. `git clone https://github.com/fellwell5/printerclub.git ~/printerclub`
3. ESC/POS only: `sudo usermod -aG lp $USER`, then log in again
4. Paperang only: `git clone https://github.com/tinyprinter/python-paperang.git ~/python-paperang` and install what it needs
5. Try it: `python3 ~/printerclub/device/printerclub_printer.py --server https://your-printerclub --printer escpos`
6. The printer prints a code. Enter it on the website under "Add printer", "Directly with printerclub"
7. To start it with the computer, change `printerclub-printer.service` to your needs, copy it to `/etc/systemd/system/` and run
   `sudo systemctl enable --now printerclub-printer`

A Paperang accepts one connection at a time, so it works either with device.li or directly. Stop the other service first.

## Which Raspberry Pi

Every Raspberry Pi with network works, the program only asks for prints and passes them on. The server draws them.
A Pi Zero W or Zero 2 W is enough. For a USB printer it needs a micro USB adapter (OTG). A printer with its own power supply never gets
its power from the Pi.

## Buttons

One or two push buttons, each between a GPIO pin and ground (GND). No resistor is needed.

1. `sudo apt install python3-gpiozero python3-lgpio`
2. Add the GPIO numbers to the command, for example `--buttons 17,27` (pins 11 and 13 on the header)
3. On the website choose what they print: "Printers", edit, "Face and buttons"

## A face in the window

Some cases let the paper run down behind a front with a window. printerclub can print a face above every print and stop the paper
so that the face stays in the window. The next print pushes it out, then it hangs at the end of that print.

1. On the website open "Printers", edit, "Face and buttons" and choose a face
2. Print the ruler and leave the paper in the printer
3. Read off the millimetres at the top and the bottom of the window and at the tear edge, and enter them
4. "Save and test" prints a face

This works for paper that hangs down at the front, so without `--no-rotate`. Every print needs as much more paper as the tear edge is away.

## Good to know

- Prints come out upside down, the same as with device.li, so you can read them while the paper hangs down at the front.
  Does the paper of your printer come out at the top, add `--no-rotate`
- The secret of the printer is in `~/.config/printerclub/printer.json`. Delete the file to start again with a new code
- Is the printer off, messages wait for two hours. Scheduled Bons wait until the end of their time window
- A print that fails three times is dropped and the owner gets a notification
- HTML prints (`/api/print/<id>/html`) need device.li

## API

Every request after the first one sends the header `X-Device-Token`.

| Request | Answer |
|---|---|
| `POST /api/device` with `{"model": "...", "language": "en"}` | `201` with `token` and `code` |
| `GET /api/device/next` | `200` with a PNG (384 dots wide, black and white) and the header `X-Job-Id`, `204` when there is nothing, `401` when the printer was deleted |
| `POST /api/device/button` with `{"button": 1}` | `200` with `printed`, which is `false` when the button has nothing to do |
| `POST /api/device/jobs/<id>` with `{"printed": true}` | `204`. After `false` or three minutes without a report the print is offered again |
