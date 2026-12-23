s/(function delete_notice\(.*?)self::under_notice_lock\(\$notice, (static function \(\) use \(\$notice\): void \{.*?\n        \})\);/$1($2)();/s
