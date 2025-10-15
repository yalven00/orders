<?php

namespace App\Tests\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class PriceControllerTest extends WebTestCase
{
    public function testGetPriceSuccess(): void
    {
        $client = static::createClient();

        $mockResponse = new MockResponse(
            '<div class="price">38.99</div>',
            ['http_code' => 200]
        );

        $client->getContainer()->set('http_client', new MockHttpClient($mockResponse));

        $client->request('GET', '/api/v1/price', [
            'factory' => 'cobsa',
            'collection' => 'manual',
            'article' => 'manu7530bcbm-manualbaltic7-5x30'
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals(38.99, $data['price']);
        $this->assertEquals('cobsa', $data['factory']);
        $this->assertEquals('manual', $data['collection']);
    }

    public function testGetPriceMissingParameters(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/v1/price', [
            'factory' => 'cobsa'
        ]);

        $this->assertResponseStatusCodeSame(400);
        $this->assertJson($client->getResponse()->getContent());

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testGetPriceNotFound(): void
    {
        $client = static::createClient();

        $mockResponse = new MockResponse('', ['http_code' => 404]);
        $client->getContainer()->set('http_client', new MockHttpClient($mockResponse));

        $client->request('GET', '/api/v1/price', [
            'factory' => 'unknown',
            'collection' => 'test',
            'article' => 'test123'
        ]);

        $this->assertResponseStatusCodeSame(404);
    }
}