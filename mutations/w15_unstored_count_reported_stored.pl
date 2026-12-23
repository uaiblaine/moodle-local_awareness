s/estimate_audience_task::resolve\(\$job\) !== null/(estimate_audience_task::resolve(\$job) || \$job->get('status') === audience_job::STATUS_READY)/
