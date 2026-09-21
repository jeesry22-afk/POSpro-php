# Automatic 80 mm receipt printing

1. Install the thermal printer in Windows.
2. Set its paper size to 80 mm in the printer preferences.
3. Make it the Windows default printer.
4. In POSPro Settings, select `80mm` and save.
5. Start POSPro with `scripts\start-pos-kiosk.bat`.

After a successful payment, POSPro animates the receipt and sends it to the default printer. The Print Receipt button repeats the same animation and prints another copy.

The browser print dialog is suppressed only in the dedicated Edge kiosk-printing session. Opening POSPro in a normal browser window uses the browser's standard print dialog.
