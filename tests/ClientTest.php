<?php

declare(strict_types=1);

namespace Tests\MaxImmo\ExternalParties;

use MaxImmo\ExternalParties\AccessToken;
use MaxImmo\ExternalParties\Client;
use MaxImmo\ExternalParties\Exception\NoAccessToken;
use MaxImmo\ExternalParties\ResponseEvaluator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

use function json_encode;

class ClientTest extends TestCase
{
    private ClientInterface|MockObject $httpClient;
    private RequestFactoryInterface|MockObject $requestFactory;
    private ResponseEvaluator|MockObject $responseEvaluator;
    private AccessToken $accessToken;
    private RequestInterface|MockObject $request;
    private ResponseInterface|MockObject $response;
    private Client $client;

    protected function setUp(): void
    {
        $this->httpClient        = $this->createMock(ClientInterface::class);
        $this->requestFactory    = $this->createMock(RequestFactoryInterface::class);
        $this->responseEvaluator = $this->createMock(ResponseEvaluator::class);
        $this->accessToken       = new AccessToken('access_token_test');
        $this->request           = $this->createMock(RequestInterface::class);
        $this->response          = $this->createMock(ResponseInterface::class);
        $this->client            = new Client($this->httpClient, $this->requestFactory, $this->responseEvaluator);

        $this->httpClient
            ->expects($this->once())
            ->method('sendRequest')
            ->willReturn($this->response);
    }

    public function testGetBrokersShouldPerformRequestUsingCorrectParameters(): void
    {
        $this->requestFactory
            ->expects($this->once())
            ->method('createRequest')
            ->with('GET', '/api/brokers')
            ->willReturn($this->request);

        $this->request
            ->expects($this->exactly(2))
            ->method('withHeader')
            ->withConsecutive(
                ['Content-Type', 'application/json'],
                ['Authorization', 'Bearer access_token_test'],
            )
            ->willReturn($this->request);

        $this->responseEvaluator
            ->method('evaluateResponse')
            ->willReturn(['foo' => 'bar']);

        $this->client->getBrokers($this->accessToken);
    }

    public function testGetRealEstateListForBrokerShouldPerformRequestUsingCorrectParameters(): void
    {
        $this->requestFactory
            ->expects($this->once())
            ->method('createRequest')
            ->with('GET', '/api/brokers/brokerId/real-estate')
            ->willReturn($this->request);

        $this->request
            ->expects($this->exactly(2))
            ->method('withHeader')
            ->withConsecutive(
                ['Content-Type', 'application/json'],
                ['Authorization', 'Bearer access_token_test'],
            )
            ->willReturn($this->request);

        $this->responseEvaluator
            ->method('evaluateResponse')
            ->willReturn(['foo' => 'bar']);

        $this->client->getRealEstateListForBroker('brokerId', $this->accessToken);
    }

    public function testGetPropertyForBrokerShouldPerformRequestUsingCorrectParameters(): void
    {
        $this->requestFactory
            ->expects($this->once())
            ->method('createRequest')
            ->with('GET', '/api/brokers/brokerId/real-estate/properties/1')
            ->willReturn($this->request);

        $this->request
            ->expects($this->exactly(2))
            ->method('withHeader')
            ->withConsecutive(
                ['Content-Type', 'application/json'],
                ['Authorization', 'Bearer access_token_test'],
            )
            ->willReturn($this->request);

        $this->responseEvaluator
            ->method('evaluateResponse')
            ->willReturn(['foo' => 'bar']);

        $this->client->getPropertyForBroker('brokerId', 1, $this->accessToken);
    }

    public function testGetProjectForBrokerShouldPerformRequestUsingCorrectParameters(): void
    {
        $this->requestFactory
            ->expects($this->once())
            ->method('createRequest')
            ->with('GET', '/api/brokers/brokerId/real-estate/projects/1')
            ->willReturn($this->request);

        $this->request
            ->expects($this->exactly(2))
            ->method('withHeader')
            ->withConsecutive(
                ['Content-Type', 'application/json'],
                ['Authorization', 'Bearer access_token_test'],
            )
            ->willReturn($this->request);

        $this->responseEvaluator
            ->method('evaluateResponse')
            ->willReturn(['foo' => 'bar']);

        $this->client->getProjectForBroker('brokerId', 1, $this->accessToken);
    }

    /**
     * @param array<string, string|null> $expectedContent
     *
     * @dataProvider partnerIdsProvider
     */
    public function testUpdatePropertyPublicationForBrokerShouldPerformRequestUsingCorrectParameters(
        ?string $partnerListingId,
        ?string $partnerAgencyId,
        array $expectedContent
    ): void {
        $stream        = $this->createMock(StreamInterface::class);
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->method('createStream')->willReturn($stream);

        $this->requestFactory
            ->expects($this->once())
            ->method('createRequest')
            ->with('PUT', '/api/brokers/brokerId/real-estate/properties/1/publication')
            ->willReturn($this->request);

        $this->request
            ->expects($this->exactly(2))
            ->method('withHeader')
            ->withConsecutive(
                ['Content-Type', 'application/json'],
                ['Authorization', 'Bearer access_token_test'],
            )
            ->willReturn($this->request);

        $stream->expects($this->once())->method('write')->with(json_encode($expectedContent));
        $this->request->expects($this->once())->method('withBody')->with($stream)->willReturn($this->request);

        $client = new Client($this->httpClient, $this->requestFactory, $this->responseEvaluator, $streamFactory);
        $client->updatePropertyPublicationForBroker(
            'brokerId',
            1,
            'CREATED',
            null,
            'https://link',
            $this->accessToken,
            $partnerListingId,
            $partnerAgencyId
        );
    }

    /**
     * @return array<string, array{string|null, string|null, array<string, string|null>}>
     */
    public function partnerIdsProvider(): array
    {
        $content       = ['status' => 'CREATED', 'status_info' => null, 'link' => 'https://link'];
        $withListingId = $content + ['partner_listing_id' => 'listing-id'];
        $withAgencyId  = $content + ['partner_agency_id' => 'agency-id'];
        $withBothIds   = $withListingId + ['partner_agency_id' => 'agency-id'];

        return [
            'without partner ids'            => [null, null, $content],
            'with both partner ids'          => ['listing-id', 'agency-id', $withBothIds],
            'with only a partner listing id' => ['listing-id', null, $withListingId],
            'with only a partner agency id'  => [null, 'agency-id', $withAgencyId],
        ];
    }

    public function testGetAccessTokenShouldPerformRequestUsingCorrectParameters(): void
    {
        $this->expectException(NoAccessToken::class);
        $this->requestFactory
            ->expects($this->once())
            ->method('createRequest')
            ->with('GET', '/api/oauth')
            ->willReturn($this->request);

        $this->request
            ->expects($this->exactly(2))
            ->method('withHeader')
            ->withConsecutive(
                ['Content-Type', 'application/json'],
                ['Authorization', 'Basic authorization'],
            )
            ->willReturn($this->request);

        $this->client->getAccessToken('authorization');
    }

    public function testGetAccessTokenShouldReturnAccessTokenIfExists(): void
    {
        $this->requestFactory
            ->expects($this->once())
            ->method('createRequest')
            ->with('GET', '/api/oauth')
            ->willReturn($this->request);

        $this->request
            ->expects($this->exactly(2))
            ->method('withHeader')
            ->withConsecutive(
                ['Content-Type', 'application/json'],
                ['Authorization', 'Basic authorization'],
            )
            ->willReturn($this->request);

        $this->responseEvaluator
            ->expects($this->any())
            ->method('evaluateResponse')
            ->willReturn(['access_token' => 'random_token']);

        $token = $this->client->getAccessToken('authorization');
        $this->assertEquals(new AccessToken('random_token'), $token);
    }
}
