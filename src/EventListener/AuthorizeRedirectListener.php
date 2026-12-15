<?php
// file generated with AI assistance: Claude Code - 2026-05-17 15:00:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiConfiguration\EventListener;

use Dmstr\ApiConfiguration\Entity\ApiConfiguration;
use Dmstr\ApiConfiguration\Extension\AuthorizableExtensionInterface;
use Dmstr\ApiConfiguration\Security\ApiConfigurationPermissions;
use Dmstr\ApiConfiguration\Service\ApiExtensionRegistry;
use Dmstr\ApiPlatformUtils\Service\UuidResolver;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Short-circuits the normal API-Platform pipeline for
 * `GET /api/admin/api_configurations/{id}/authorize` when the caller
 * accepts text/html — replies with a 303 redirect straight to the auth
 * provider so that a direct browser click lands at e.g. Basecamp in one hop.
 *
 * JSON-LD (Hydra) and XHR callers keep the regular pipeline → JSON body
 * with `authorizeUrl`/`state` from {@see ApiConfigurationAuthorizeProvider}.
 *
 * Runs after the Symfony firewall (priority < 8), so the token is
 * available, but before API Platform's own security check: the listener
 * therefore checks the operation's permission
 * ({@see ApiConfigurationPermissions::AUTHORIZE}) itself. It does so before
 * looking up the configuration, so a denied caller always gets the same
 * answer and cannot probe ids by a 404 or 409. A denial throws Symfony's
 * {@see AccessDeniedException}, which the firewall turns into 403 for an
 * authenticated caller and into its entry point (401) for an anonymous one.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
final class AuthorizeRedirectListener
{
    private const URI_PATTERN = '#^/api/admin/api_configurations/([^/]+)/authorize/?$#';

    public function __construct(
        private readonly UuidResolver $uuidResolver,
        private readonly ApiExtensionRegistry $extensionRegistry,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        #[Autowire(param: 'app.oauth.redirect_uri')]
        private readonly string $defaultRedirectUri,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        if ($request->getMethod() !== 'GET') {
            return;
        }
        if (!preg_match(self::URI_PATTERN, $request->getPathInfo(), $matches)) {
            return;
        }
        if (!$this->wantsHtml($request)) {
            return;
        }
        if (!$this->authorizationChecker->isGranted(ApiConfigurationPermissions::AUTHORIZE)) {
            throw new AccessDeniedException();
        }

        $config = $this->uuidResolver->findByPartialUuid(ApiConfiguration::class, $matches[1]);
        if (!$config instanceof ApiConfiguration) {
            return; // let API Platform deliver the 404
        }

        $extension = $this->extensionRegistry->has($config->getType())
            ? $this->extensionRegistry->get($config->getType())
            : null;
        if (!$extension instanceof AuthorizableExtensionInterface) {
            return; // let API Platform deliver the 409
        }

        $redirectUri = (string) ($request->query->get('redirectUri') ?? '');
        if ($redirectUri === '') {
            $redirectUri = $this->defaultRedirectUri;
        }

        $authorizeUrl = $extension->buildAuthorizeUrl($config, $redirectUri, (string) $config->getId());

        $event->setResponse(new RedirectResponse($authorizeUrl, 303));
    }

    private function wantsHtml(Request $request): bool
    {
        // Browsers send text/html first and a `*/*` fallback last; a bare
        // `*/*` (curl, fetch) names no text/html and stays on the JSON path
        $accept = (string) $request->headers->get('Accept', '');
        $htmlPos = stripos($accept, 'text/html');
        if ($htmlPos === false) {
            return false;
        }
        $jsonPos = stripos($accept, 'application/ld+json');
        if ($jsonPos === false) {
            $jsonPos = stripos($accept, 'application/json');
        }

        return $jsonPos === false || $htmlPos < $jsonPos;
    }
}
