<?php

/**
 * This file is part of the tarantool/client package.
 *
 * (c) Eugene Leonovich <gen.work@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Tarantool\Client\Packer\Extension;

use MessagePack\Extension;
use MessagePack\Packer;
use MessagePack\Unpacker;
use Symfony\Component\Uid\Uuid;

final class UuidExtension implements Extension
{
    private const TYPE = 2;

    #[\Override]
    public function getType() : int
    {
        return self::TYPE;
    }

    #[\Override]
    public function pack(Packer $packer, $value) : ?string
    {
        if (!$value instanceof Uuid) {
            return null;
        }

        return $packer->packExt(self::TYPE, $value->toBinary());
    }

    /**
     * @return Uuid
     */
    #[\Override]
    public function unpackExt(Unpacker $unpacker, int $extLength, int $maxDepth)
    {
        return Uuid::fromString($unpacker->read($extLength));
    }
}
