s/(            \/\/ Logged once the notice exists.*?\$event->trigger\(\);\n\n)(            \$save = new notice_save.*?\$save->write\(\);\n)/$2$1/s
