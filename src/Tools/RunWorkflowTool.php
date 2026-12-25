<?php

declare(strict_types=1);

namespace FancyFlow\Mcp\Tools;

use FancyFlow\Mcp\Support\Reply;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('run_workflow')]
#[Title('Run Workflow')]
#[Description('Execute the workflow with fancy-flow-php\'s engine and the batteries-included default executors (deterministic in-memory / echo fakes — no network, no API keys), and return the per-node outputs plus ok/error. This is a smoke test of the graph\'s wiring and routing, not a production run against real services. Refuses to run a graph with validation errors. Pass initial_inputs to give each trigger the data a real start would give it, keyed by node id.')]
final class RunWorkflowTool extends FlowTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'workflow_id' => $schema->string()->description('The workflow id.')->required(),
            'initial_inputs' => $schema->object()->description('Optional. What each trigger receives, keyed by node id: { "<node_id>": { "<field>": <value> } }. Use the same fields a real request or start sends, with no wrapper. Example: { "webhook-1": { "id": "42", "urgent": true } }; the next node then reads {{ in.id }} and {{ in.urgent }}. Do not wrap the fields in the port name "out": the run would look right here and read nothing from a real request.'),
        ];
    }

    protected function act(Request $request): Response
    {
        $draft = $this->draftOrFail((string) $request->get('workflow_id'));

        $inputs = $this->objectArg($request, 'initial_inputs') ?? [];

        $reply = ['workflow_id' => $draft->id] + $this->authoring->run($draft, $inputs);
        $warnings = self::wrappedSeeds($inputs);

        return Reply::json($warnings === [] ? $reply : $reply + ['warnings' => $warnings]);
    }

    /**
     * A seed whose only key is the output port's name. The trigger passes it on
     * as data, so `{{ in.out.id }}` resolves in this test run and is empty for
     * every real request. A warning, not a refusal: a payload may really have
     * one field called "out".
     *
     * @param  array<string,mixed>  $inputs
     * @return list<string>
     */
    private static function wrappedSeeds(array $inputs): array
    {
        $warnings = [];
        foreach ($inputs as $nodeId => $seed) {
            if (is_array($seed) && array_keys($seed) === ['out'] && is_array($seed['out'])) {
                $warnings[] = "initial_inputs for \"{$nodeId}\" is wrapped in \"out\", which is the port name, not a field. A real start sends the fields directly, so {{ in.out.<field> }} works in this run and is empty in production. Seed the fields themselves, read them as {{ in.<field> }}, and run again.";
            }
        }

        return $warnings;
    }
}
