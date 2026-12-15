<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast\Commands;

use Illuminate\Console\Command;
use Matth\EventStack\DTOs\MagicGuids;
use Matth\EventStack\Services\Common\RabbitMqLog;
use Matth\EventStack\Services\Common\RabbitMq\Queue;
use Matth\EventStack\Services\Common\RabbitMq\Stream;
use Matth\EventStack\Bridge\PhoneTrack\WebSocketBroadcastGuids;
use Matth\EventStack\Bridge\WebSocketBroadcast\Events\RabbitMqLogMessageEvent;


class Dump extends Command
{
    use \Matth\EventStack\Services\Common\UsesRabbitMq;

    protected $signature = "eventstack:bridge:websocketbroadcast {--queue=} {--stream=s-eventstack-logs} {--nojson}";

    public function handle()
    {
        $queue     = $this->option("queue");
        $stream    = $this->option("stream");
        $broadcast = $this->option("broadcast-websockets");

        if (!$queue && !$stream) {
            $this->error("Must specify one or t'tother of --stream= or --queue=");
            exit(1);
        }
        if ($queue && $stream) {
            $this->error("Can specify only one of --stream= or --queue=");
            exit(1);
        }
        if ($queue) {
            $this->info("Listening for messages on queue $queue");
            $source = new Queue($queue);
            $what   = "--queue=$queue";
        }
        if ($stream) {
            $this->info("Listening for messages on stream $stream");
            $source = new Stream($stream);
            $what   = "--stream=$stream";
        }

        RabbitMqLog::text(guid: WebSocketBroadcastGuids::LISTENER_STARTUP, msg: "startup: eventstack:bridge:websocketbroadcast $what");

        $source->listen(function ($body, $headers) {

            $content_type = "text/plain";
            if (array_key_exists("content_type", $headers)) {
                $content_type = $headers["content_type"];
                switch ($content_type) {
                    case "application/json":
                        if ($this->option("nojson")) return;
                        break;
                }
            }

            event(new RabbitMqLogMessageEvent($content_type, $headers, $body));
        });
    }
}
