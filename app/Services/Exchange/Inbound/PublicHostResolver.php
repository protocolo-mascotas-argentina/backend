<?php

namespace App\Services\Exchange\Inbound;

/**
 * Turns a host a partner gave us into an address that is safe to connect to:
 * a public one. Anything resolving to a private, loopback or reserved range is
 * refused, so a photo url can't make our server reach inside our network.
 */
class PublicHostResolver
{
    /**
     * A public IPv4 address for the host, or null when it has none or any of
     * its addresses is not public.
     */
    public function publicAddress(string $host): ?string
    {
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            return null;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return $addresses[0];
    }
}
