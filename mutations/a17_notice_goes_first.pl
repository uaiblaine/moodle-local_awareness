s/(        \$fs = get_file_storage\(\);\n        foreach \(\['content', 'bgimage'\] as \$filearea\) \{.*?)        \$notice->delete\(\);\n/        \$notice->delete();\n$1/s
