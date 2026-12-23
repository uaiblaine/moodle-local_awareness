s/return \$write\(\);\n        \} finally \{\n            \$lock->release\(\);/return \$write();\n        } finally {\n            unset(\$write);/
