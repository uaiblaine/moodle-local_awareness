s/(        )\$notice->withdraw\(\);\n(.*?)        \$notice->delete\(\);\n/${1}\$notice->withdraw();\n        \$notice->delete();\n$2/s
