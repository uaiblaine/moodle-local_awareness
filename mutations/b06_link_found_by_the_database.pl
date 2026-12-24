s/self::get_records\(\['noticeid' => \$data->noticeid\], 'id'\)/self::get_records(['noticeid' => \$data->noticeid, 'link' => \$data->link], 'id')/;
s/if \(content_links::same_address\([^\n]+\) \{/if (true) {/;
