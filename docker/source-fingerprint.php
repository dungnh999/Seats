<?php
$files=['artisan','composer.json','composer.lock','package.json','package-lock.json','public/index.php'];
foreach(['app','bootstrap','config','database','routes','resources'] as $directory) {
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory,FilesystemIterator::SKIP_DOTS)) as $file) {
        $path=str_replace('\\','/',$file->getPathname());
        if($file->isFile() && !str_starts_with($path,'bootstrap/cache/')) $files[]=$path;
    }
}
sort($files); $hash=hash_init('sha256');
foreach($files as $path) {
    if(!is_file($path)) throw new RuntimeException('Missing source file: '.$path);
    hash_update($hash,$path."\0".hash_file('sha256',$path)."\n");
}
echo hash_final($hash);
