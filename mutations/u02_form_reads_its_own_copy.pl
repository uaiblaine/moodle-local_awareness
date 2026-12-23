s/return \$noticeid > 0 \? \(awareness::get_record\(\['id' => \$noticeid\]\) \?: null\) : null;/return \$noticeid > 0 ? \$this->get_persistent() : null;/
