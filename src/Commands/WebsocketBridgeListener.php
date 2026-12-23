<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast\Commands;

use Exception;
use Illuminate\Support\Str;
use Matth\EventStack\Common\Services\EventStack;
use Matth\EventStack\Common\Services\UsesRabbitMq;
use Matth\EventStack\Common\Services\RabbitMq\Queue;
use Matth\EventStack\Common\Services\RabbitMq\Stream;
use Matth\EventStack\Common\Services\ArtisanListener;
use Matth\EventStack\Common\Exceptions\ReverbServerDown;
use Matth\EventStack\Common\Exceptions\InvalidPlacementException;
use Matth\EventStack\Bridge\WebSocketBroadcast\WebSocketBroadcastGuids;
use Matth\EventStack\Bridge\WebSocketBroadcast\Events\RabbitMqLogMessageEvent;


class WebsocketBridgeListener extends ArtisanListener
{
    use UsesRabbitMq;

    protected $signature = "eventstack:bridge:websocketbroadcast {--queue=} {--stream=s-eventstack-logs} {--nojson} {--timeout=10}";
    protected const string SERVICE_GUID = WebSocketBroadcastGuids::SERVICE_GUID;
    public string $service_name = "websockets";

    protected function init()
    {
        $queue  = $this->option("queue");
        $stream = $this->option("stream");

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
        }
        if ($stream) {
            $this->info("Listening for messages on stream $stream");
            $source = new Stream($stream);
        }

        $this->source = $source;
    }

    protected function onMessage(array $headers, mixed $payload, string $hostname)
    {
        $content_type = "text/plain";
        if (array_key_exists("content_type", $headers)) {
            $content_type = $headers["content_type"];
            switch ($content_type) {
                case "application/json":
                    if ($this->option("nojson")) return;
                    break;
            }
        }
        try {
            event(new RabbitMqLogMessageEvent($content_type, $payload, $headers));
        }
        catch (\Throwable $e) {
            if (Str::contains($e->getMessage(), "cURL error 7: Failed to connect to")) {
                $this->warn("Could not talk to reverb server");
                throw new ReverbServerDown();
            }
            throw $e;
        }
    }

    protected function onLoopRestart():bool
    {
        ArtisanListener::printpid("WebsocketBridgeListener: onLoopRestart");
        return false;
    }

    public function _handle()
    {
        $hostname = trim(`hostname`);


        //RabbitMqLog::text(guid: WebSocketBroadcastGuids::LISTENER_STARTUP, msg: "startup: eventstack:bridge:websocketbroadcast $what");

        EventStack::logServiceStatus(WebSocketBroadcastGuids::LISTENER_STARTUP, "websockets", EventStack::SERVICESTARTUP, hostname: $hostname);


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
                }, timeout: EventStack::LOOP_INTERVAL);
            }
            catch (InvalidPlacementException $e) {
                print "Placement of " . $this->service_name . " on " . $hostname . " rejected\n";
                $continue = FALSE;
            }
            catch (Exception $e) {
                $this->error("OOPS: " . $e->getMessage());
                $continue = FALSE;
            }
        } while ($continue);
    }
}
