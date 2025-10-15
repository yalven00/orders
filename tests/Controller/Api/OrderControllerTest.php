<?php

namespace App\Tests\Controller\Api;

use App\Entity\Factory;
use App\Entity\Collection;
use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class OrderControllerTest extends WebTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $client = static::createClient();
        $this->em = $client->getContainer()->get('doctrine')->getManager();

        // Create test data
        $factory = new Factory();
        $factory->setName('test_factory');
        $factory->setCountry('Test Country');
        $this->em->persist($factory);

        $collection = new Collection();
        $collection->setFactory($factory);
        $collection->setName('test_collection');
        $this->em->persist($collection);

        for ($i = 0; $i < 10; $i++) {
            $order = new Order();
            $order->setFactory($factory);
            $order->setCollection($collection);
            $order->setArticle("article-{$i}");
            $order->setPrice('10.00');
            $order->setQuantity($i + 1);
            $order->setCustomerName("Customer {$i}");
            $order->setCustomerEmail("customer{$i}@test.com");
            $this->em->persist($order);
        }

        $this->em->flush();
    }

    public function testListOrders(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/orders');

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('meta', $data);
    }

    public function testShowOrder(): void
    {
        $client = static::createClient();
        
        $order = $this->em->getRepository(Order::class)->findOneBy([]);
        $client->request('GET', "/api/v1/orders/{$order->getId()}");

        $this->assertResponseIsSuccessful();
        
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals($order->getId(), $data['data']['id']);
    }

    public function testShowOrderNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/orders/9999');

        $this->assertResponseStatusCodeSame(404);
    }
}