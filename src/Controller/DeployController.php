<?php

namespace App\Controller;

use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;

/** The host has no shell: the deployment asks the site itself to update its database. */
class DeployController
{
    // the request is signed with APP_SECRET, which is never sent, and only for a few minutes
    #[Route('/_deploy/migrate', name: 'deployMigrate', methods: 'POST')]
    public function migrate(Request $request, KernelInterface $kernel, LoggerInterface $logger, #[Autowire('%kernel.secret%')] string $secret): Response
    {
        [$time, $signature] = explode(':', (string) $request->headers->get('X-Deploy-Signature'), 2) + ['', ''];
        if ('' === $secret || abs(time() - (int) $time) > 300 || !hash_equals(hash_hmac('sha256', 'migrate:'.$time, $secret), $signature)) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        $application = new Application($kernel);
        $application->setAutoExit(false);
        $output = new BufferedOutput();
        $input = new ArrayInput(['command' => 'doctrine:migrations:migrate', '--allow-no-migration' => true]);
        $input->setInteractive(false);

        if (0 !== $application->run($input, $output)) {
            // kept on the server: the log of the deployment is public
            $logger->error($output->fetch());

            return new Response("Migration failed, see the logs of the server.\n", Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new Response("Database up to date.\n");
    }
}
