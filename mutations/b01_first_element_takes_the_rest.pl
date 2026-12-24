s/'<' \. self::WRAPPER \. '>' \. \$encoded \. '<\/' \. self::WRAPPER \. '>',/\$encoded,/;
s/return substr\(\$html, [^\n]+/return \$html;/;
