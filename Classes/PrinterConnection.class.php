<?php
/**
 * The way to a printer. device.li and the direct connection are equal,
 * the address of the printer decides: https://device.li/... or direct:<number>.
 */
class PrinterConnection
{
    /** @return Deviceli|DirectPrinter both have the same methods */
    public static function to(string $printer_uri)
    {
        return self::isDirect($printer_uri) ? new DirectPrinter() : new Deviceli();
    }

    public static function isDirect(string $printer_uri): bool
    {
        return str_starts_with($printer_uri, DirectPrinter::PREFIX);
    }
}
