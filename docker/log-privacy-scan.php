<?php
// Input: one private token line followed by captured container logs. Never echo input.
$token=trim((string)fgets(STDIN));
if(!preg_match('/\A[a-f0-9]{64}\z/',$token)) throw new RuntimeException('Missing verification credential.');
$logs=stream_get_contents(STDIN);
foreach(glob('/var/www/html/storage/logs/*.log') as $file) {
    if(is_file($file) && !is_link($file)) $logs.=file_get_contents($file);
}
$secrets=[$token];
foreach(['app-key','db-password','root-password'] as $name) {
    $path='/run/seats/'.$name;
    if(!is_readable($path)) throw new RuntimeException('Cannot read mounted secret for comparison.');
    $value=trim(file_get_contents($path));
    if($value==='') throw new RuntimeException('Empty mounted secret.');
    $secrets[]=$value;
}
foreach($secrets as $secret) {
    if(str_contains($logs,$secret)) { fwrite(STDERR,"FAIL: sensitive value found in runtime logs; inspect locally.\n"); exit(1); }
}
if(preg_match('~registrations/[a-f0-9]{64}|[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}~i',$logs)) {
    fwrite(STDERR,"FAIL: private path or email found in runtime logs; inspect locally.\n"); exit(1);
}
$apache=file_get_contents('/etc/apache2/sites-available/000-default.conf');
if(!preg_match('~^\s*CustomLog\s+/dev/null\s+common\s*$~m',$apache)) {
    fwrite(STDERR,"BLOCKED: access-log configuration differs; inspect before approval.\n"); exit(1);
}
echo "PASS: captured container/application logs contain no scanned secret, private token path or email.\n";
echo "PASS: runtime Apache access logging is disabled.\n";
