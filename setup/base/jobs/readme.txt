Put scheduled tasks here and run them from cron.

A job named send_reminders lives at jobs/send_reminders.php and defines a
SendRemindersJob class (extending ApplicationController) with an index() function.

Run it from the app folder:

    vendor/bin/pooch-job send_reminders

To run it every night at 2am, add a line like this to the server's crontab:

    0 2 * * * cd /var/www/pound && vendor/bin/pooch-job send_reminders >> /var/log/pound-jobs.log 2>&1

Hosts that can't run commands from cron can request /jobs/send_reminders with
the job key instead (see Scheduled Jobs in Pooch's README).
