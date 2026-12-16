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

namespace Tarantool\Client\Packer;

use MessagePack\BigIntMode;
use MessagePack\Exception\UnpackingFailedException;
use MessagePack\Extension;
use MessagePack\Packer;
use MessagePack\StringMode;
use MessagePack\Unpacker;
use Tarantool\Client\Exception\UnexpectedResponse;
use Tarantool\Client\Keys;
use Tarantool\Client\Packer\Extension\DecimalExtension;
use Tarantool\Client\Packer\Extension\ErrorExtension;
use Tarantool\Client\Packer\Extension\UuidExtension;
use Tarantool\Client\Packer\Packer as ClientPacker;
use Tarantool\Client\Request\Request;
use Tarantool\Client\Response;

final class PurePacker implements ClientPacker
{
    private Packer $packer;
    private Unpacker $unpacker;

    public function __construct(?Packer $packer = null, ?Unpacker $unpacker = null)
    {
        $this->packer = $packer ?: new Packer(stringMode: StringMode::ForceString);
        $this->unpacker = $unpacker ?: new Unpacker(bigIntMode: \extension_loaded('decimal') ? BigIntMode::AsDecimal : BigIntMode::AsString);
    }

    public static function fromExtensions(Extension $extension, Extension ...$extensions) : self
    {
        $extensions = [-1 => $extension] + $extensions;

        return new self(
            new Packer(stringMode: StringMode::ForceString, transformers: $extensions),
            new Unpacker(bigIntMode: \extension_loaded('decimal') ? BigIntMode::AsDecimal : BigIntMode::AsString, extensions: $extensions)
        );
    }

    public static function fromAvailableExtensions() : self
    {
        $extensions = [new UuidExtension(), new ErrorExtension()];
        if (\extension_loaded('decimal')) {
            $extensions[] = new DecimalExtension();

            return new self(
                new Packer(stringMode: StringMode::ForceString, transformers: $extensions),
                new Unpacker(bigIntMode: BigIntMode::AsDecimal, extensions: $extensions)
            );
        }

        return new self(
            new Packer(stringMode: StringMode::ForceString, transformers: $extensions),
            new Unpacker(bigIntMode: BigIntMode::AsString, extensions: $extensions)
        );
    }

    #[\Override]
    public function pack(Request $request, int $sync) : string
    {
        // Hot path optimization
        $packet = \pack('C*', 0x82, Keys::CODE, $request->getType(), Keys::SYNC).
            $this->packer->packInt($sync).
            $this->packer->packMap($request->getBody());

        return PacketLength::pack(\strlen($packet)).$packet;
    }

    #[\Override]
    public function unpack(string $packet) : Response
    {
        $this->unpacker->reset($packet);

        try {
            return new Response($this->unpacker->unpackMap(), $this->unpacker->unpackMap());
        } catch (UnpackingFailedException $e) {
            throw new UnexpectedResponse('Unable to unpack response', 0, $e);
        }
    }
}
