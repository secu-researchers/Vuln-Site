<?php
if (PHP_SAPI !== 'cli' || getenv('BOARD_TEST'))
	exit(1);
chdir(__DIR__);
$port = filter_var($argv[1] ?? '8765', FILTER_VALIDATE_INT);
if (!$port || $port < 1024 || $port > 65535)
{
	fwrite(STDERR, "Invalid port.\n");
	exit(1);
}
$address = "127.0.0.1:$port";
$url = "http://$address/?page=dashboard";
$server = proc_open([PHP_BINARY,'-n','-d','extension_dir=.runtime/ext','-d','extension=pdo_sqlite',
	'-d','extension=mbstring','-d','session.save_path='.__DIR__.'/storage','-d','display_errors=0',
	'-d','log_errors=1','-S',$address,'-t','public'],[STDIN,STDOUT,STDERR],$pipes);
if (!is_resource($server))
	exit(1);
register_shutdown_function(function () use ($server)
{
	if (proc_get_status($server)['running'])
		proc_terminate($server);
	proc_close($server);
});
$context = stream_context_create(['http'=>['timeout'=>2,'follow_location'=>0]]);
for ($i=0; $i<12; $i++)
{
	usleep(250000);
	if (!proc_get_status($server)['running'])
		break;
	$html = @file_get_contents($url,false,$context);
	if ($html===false && empty($http_response_header))
		continue;
	if (!$html || !str_contains($html,'name="action" value="unlock"') || !proc_get_status($server)['running'])
		break;
	echo "Dashboard ready: $url (HTTP 200). Keep this window open. Ctrl+C to stop.\n";
	if (($argv[2] ?? '') !== '--no-browser')
	{
		passthru('start "" "'.$url.'"',$status);
		if ($status!==0)
			fwrite(STDERR,"Open $url in your browser.\n");
	}
	while (proc_get_status($server)['running'])
		sleep(1);
	break;
}
fwrite(STDERR,"Dashboard unavailable. Check PHP output and port $port.\n");
exit(1);
