<?php

namespace SwooleTW\Http\Tests\Transformers;

use Illuminate\Http\Request as IlluminateRequest;
use Mockery as m;
use Swoole\Http\Request as SwooleRequest;
use SwooleTW\Http\Tests\TestCase;
use SwooleTW\Http\Transformers\Request;

class RequestTest extends TestCase
{
    public function testMake()
    {
        $request = Request::make($this->swooleRequest());

        $this->assertInstanceOf(Request::class, $request);
    }

    public function testToIlluminate()
    {
        $illuminateRequest = Request::make($this->swooleRequest())->toIlluminate();

        $this->assertInstanceOf(IlluminateRequest::class, $illuminateRequest);
    }

    public function testHandleStatic()
    {
        $realPath = false;
        $this->mockMethod('realpath', function () use (&$realPath) {
            $realPath = true;
            return '/foo.css';
        });

        $isFile = false;
        $this->mockMethod('is_file', function () use (&$isFile) {
            return $isFile = true;
        });

        $fileSize = false;
        $this->mockMethod('filesize', function () use (&$fileSize) {
            $fileSize = true;

            return 1;
        });

        $this->mockMethod('pathinfo', function () {
            return 'css?id=bfaf14972de9d89ae8fc';
        });

        $response = m::mock('response');
        $response->shouldReceive('status')
                 ->with(200)
                 ->once();
        $response->shouldReceive('header')
                 ->with('Content-Type', 'text/css')
                 ->once();
        $response->shouldReceive('sendfile')
                 ->with('/foo.css')
                 ->once();

        Request::handleStatic($this->swooleRequest(), $response, '/');

        $this->assertTrue($realPath);
        $this->assertTrue($isFile);
        $this->assertTrue($fileSize);
    }

    public function testHandleStaticWithBlackList()
    {
        $request = $this->swooleRequest();
        $request->server['request_uri'] = 'foo.php';

        $result = Request::handleStatic($request, null, '/');
        $this->assertFalse($result);
    }

    public function testHandleStaticWithNoneFile()
    {
        $realPath = false;
        $this->mockMethod('realpath', function () use (&$realPath) {
            $realPath = true;

            return false;
        });

        $result = Request::handleStatic($this->swooleRequest(), null, '/');
        $this->assertFalse($result);
        $this->assertTrue($realPath);
    }

    /**
     * Swoole 5 declares rawContent(): string|false, which a PHP 7.4 compatible
     * subclass cannot override, so let Mockery generate the signature instead.
     */
    protected function swooleRequest(): SwooleRequest
    {
        $request = m::mock(SwooleRequest::class)->makePartial();
        $request->get = [];
        $request->post = [];
        $request->header = ['foo' => 'bar'];
        $request->server = [
            'HTTP_CONTENT_LENGTH' => 0,
            'CONTENT_LENGTH' => 0,
            'HTTP_CONTENT_TYPE' => null,
            'CONTENT_TYPE' => null,
            'request_uri' => 'foo.bar',
        ];
        $request->cookie = [];
        $request->files = [];
        $request->fd = 1;
        $request->shouldReceive('rawContent')->andReturn('foo=bar');

        return $request;
    }

    protected function mockMethod($name, \Closure $function, $namespace = null)
    {
        parent::mockMethod($name, $function, 'SwooleTW\Http\Transformers');
    }
}
