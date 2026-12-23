s/(\$event = \\local_awareness\\event\\awareness_updated::create\(\$params\);\n        \$event->trigger\(\);\n)/$1\n        \\local_awareness\\audience\\notice_audience::refresh(\$awareness);/
