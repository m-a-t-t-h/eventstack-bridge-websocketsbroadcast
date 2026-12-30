<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast\Commands;

use Illuminate\Support\Str;
use Matth\EventStack\Common\Services\UsesRabbitMq;
use Matth\EventStack\Common\Services\RabbitMq\Queue;
use Matth\EventStack\Common\Services\RabbitMq\Stream;
use Matth\EventStack\Common\Services\ArtisanListener;
use Matth\EventStack\Common\Exceptions\ReverbServerDown;
use Matth\EventStack\Bridge\WebSocketBroadcast\WebSocketBroadcastGuids;
use Matth\EventStack\Bridge\WebSocketBroadcast\Events\RabbitMqLogMessageEvent;

class ListenBridgeBroadcastToWebsockets extends ArtisanListener
{
    use UsesRabbitMq;

    protected $signature = "eventstack:listen:broadcast-bridge-websockets {--queue=} {--stream=s-eventstack-logs} {--nojson} {--timeout=10}";
    protected const string SERVICE_GUID = WebSocketBroadcastGuids::SERVICE_GUID;
    public string $service_name = "broadcast-bridge-websockets";

    protected function init()
    {
        $queue  = $this->option("queue");
        $stream = $this->option("stream");

        if (!$queue && !$stream) {
            $this->error("Must specify one or t'tother of --stream= or --queue=");
            exit(1);
        }
        if ($queue && $stream) {
            $stream = null;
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

    /**
     * @throws \Throwable
     * @throws ReverbServerDown
     */
    protected function onMessage(array $headers, mixed $payload, string $hostname)
    {
        $is_logged = FALSE;
        try {
            event(new RabbitMqLogMessageEvent($headers, $payload));
        }
        catch (ReverbServerDown $e) {
            //if (++$is_logged % 10 === 0)
                self::printpid("Reverb server down. Sleeping.");
        }
        catch (\Throwable $e) {
            if (Str::contains($e->getMessage(), "cURL error 7: Failed to connect to")) throw new ReverbServerDown();
            throw $e;
        }
    }

    protected function onLoopRestart(): bool
    {
        return FALSE;
    }
}
