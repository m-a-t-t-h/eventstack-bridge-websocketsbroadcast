<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast\Commands;

use Matth\EventStack\Common\Services\EventStack;
use Matth\EventStack\Common\Services\UsesRabbitMq;
use Matth\EventStack\Common\Services\RabbitMq\Queue;
use Matth\EventStack\Common\Services\RabbitMq\Stream;
use Matth\EventStack\Common\Services\ArtisanListener;
use Matth\EventStack\Bridge\WebSocketBroadcast\WebSocketBroadcastGuids;
use Matth\EventStack\Bridge\WebSocketBroadcast\Events\RabbitMqLogMessageEvent;


class RabbitMqListener extends ArtisanListener
{
    use UsesRabbitMq;

    public string $service_name = "websockets";

    protected $signature = "eventstack:bridge:websocketbroadcast {--queue=} {--stream=s-eventstack-logs} {--nojson}";

    public function handle()
    {
        $hostname = trim(`hostname`);
        $queue    = $this->option("queue");
        $stream   = $this->option("stream");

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

        //RabbitMqLog::text(guid: WebSocketBroadcastGuids::LISTENER_STARTUP, msg: "startup: eventstack:bridge:websocketbroadcast $what");

        EventStack::logServiceStartup(WebSocketBroadcastGuids::LISTENER_STARTUP, "websockets", EventStack::SERVICESTARTUP, hostname: $hostname);


        $continue = TRUE;
        do {
            try {
                $this->assertThat($this->service_name, -1)->CanRunOn($hostname);

                print "Listening ...\n";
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

                    event(new RabbitMqLogMessageEvent($content_type, $body, $headers));
                }, timeout:  \Matth\EventStack\Common\Services\EventStack::LOOP_INTERVAL);
            }
            catch (\Matth\EventStack\Common\Exceptions\InvalidPlacementException $e) {
                print "Placement of " . $this->service_name . " on " . $hostname . " rejected\n";
                $continue = false;
            }
            catch (\Exception $e) {
                $this->error("OOPS: " . $e->getMessage());
                $continue = false;
            }
        } while ($continue);
    }
}
