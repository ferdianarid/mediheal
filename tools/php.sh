#!/bin/sh
exec /c/xampp/php/php.exe -c D:/pharamacy/.local/php -d opcache.enable_cli=0 "$@"
