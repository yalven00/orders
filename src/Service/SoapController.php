<?php

namespace App\Controller;

use App\Entity\Factory;
use App\Entity\Collection;
use App\Entity\Order;
use App\Service\ManticoreSearchService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/soap')]
class SoapController extends AbstractController
{
    #[Route('/orders', name: 'soap_orders', methods: ['GET', 'POST'])]
    public function handleSoap(Request $request, EntityManagerInterface $em, ManticoreSearchService $searchService): Response
    {
        if ($request->getQueryString() === 'wsdl') {
            return $this->generateWsdl();
        }

        $soapServer = new \SoapServer(
            $this->generateUrl('soap_orders', [], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL) . '?wsdl'
        );

        $soapServer->setObject(new class($em, $searchService) {
            private EntityManagerInterface $em;
            private ManticoreSearchService $searchService;

            public function __construct(EntityManagerInterface $em, ManticoreSearchService $searchService)
            {
                $this->em = $em;
                $this->searchService = $searchService;
            }

            public function createOrder(
                string $factory,
                string $collection,
                string $article,
                float $price,
                int $quantity,
                string $customerName,
                string $customerEmail,
                string $customerPhone = ''
            ): array {
                try {
                    $this->em->getConnection()->beginTransaction();

                    // Find or create factory
                    $factoryEntity = $this->em->getRepository(Factory::class)->findOneBy(['name' => $factory]);
                    if (!$factoryEntity) {
                        $factoryEntity = new Factory();
                        $factoryEntity->setName($factory);
                        $factoryEntity->setCountry('Unknown');
                        $this->em->persist($factoryEntity);
                    }

                    // Find or create collection
                    $collectionEntity = $this->em->getRepository(Collection::class)->findOneBy([
                        'factory' => $factoryEntity,
                        'name' => $collection
                    ]);
                    if (!$collectionEntity) {
                        $collectionEntity = new Collection();
                        $collectionEntity->setFactory($factoryEntity);
                        $collectionEntity->setName($collection);
                        $this->em->persist($collectionEntity);
                    }

                    // Create order
                    $order = new Order();
                    $order->setFactory($factoryEntity);
                    $order->setCollection($collectionEntity);
                    $order->setArticle($article);
                    $order->setPrice((string) $price);
                    $order->setQuantity($quantity);
                    $order->setCustomerName($customerName);
                    $order->setCustomerEmail($customerEmail);
                    $order->setCustomerPhone($customerPhone);
                    $order->setStatus(Order::STATUS_PENDING);

                    $this->em->persist($order);
                    $this->em->flush();

                    // Update search index
                    $this->searchService->updateIndex([
                        'id' => $order->getId(),
                        'article' => $order->getArticle(),
                        'factory_name' => $factoryEntity->getName(),
                        'collection_name' => $collectionEntity->getName(),
                        'customer_name' => $customerName,
                        'status' => $order->getStatus(),
                        'ordered_at' => $order->getOrderedAt()->getTimestamp()
                    ]);

                    $this->em->getConnection()->commit();

                    return [
                        'success' => true,
                        'order_id' => $order->getId(),
                        'message' => 'Order created successfully'
                    ];

                } catch (\Exception $e) {
                    $this->em->getConnection()->rollBack();
                    
                    return [
                        'success' => false,
                        'error' => $e->getMessage()
                    ];
                }
            }
        });

        $response = new Response();
        $response->headers->set('Content-Type', 'text/xml; charset=utf-8');

        ob_start();
        $soapServer->handle();
        $response->setContent(ob_get_clean());

        return $response;
    }

    private function generateWsdl(): Response
    {
        $wsdl = '<?xml version="1.0" encoding="UTF-8"?>
<definitions name="OrderService"
             targetNamespace="urn:OrderService"
             xmlns:tns="urn:OrderService"
             xmlns:soap="http://schemas.xmlsoap.org/wsdl/soap/"
             xmlns:xsd="http://www.w3.org/2001/XMLSchema"
             xmlns:soapenc="http://schemas.xmlsoap.org/soap/encoding/"
             xmlns:wsdl="http://schemas.xmlsoap.org/wsdl/"
             xmlns="http://schemas.xmlsoap.org/wsdl/">
    
    <types>
        <xsd:schema targetNamespace="urn:OrderService">
            <xsd:element name="createOrderRequest">
                <xsd:complexType>
                    <xsd:sequence>
                        <xsd:element name="factory" type="xsd:string"/>
                        <xsd:element name="collection" type="xsd:string"/>
                        <xsd:element name="article" type="xsd:string"/>
                        <xsd:element name="price" type="xsd:float"/>
                        <xsd:element name="quantity" type="xsd:int"/>
                        <xsd:element name="customerName" type="xsd:string"/>
                        <xsd:element name="customerEmail" type="xsd:string"/>
                        <xsd:element name="customerPhone" type="xsd:string"/>
                    </xsd:sequence>
                </xsd:complexType>
            </xsd:element>
            <xsd:element name="createOrderResponse">
                <xsd:complexType>
                    <xsd:sequence>
                        <xsd:element name="success" type="xsd:boolean"/>
                        <xsd:element name="order_id" type="xsd:int" minOccurs="0"/>
                        <xsd:element name="message" type="xsd:string" minOccurs="0"/>
                        <xsd:element name="error" type="xsd:string" minOccurs="0"/>
                    </xsd:sequence>
                </xsd:complexType>
            </xsd:element>
        </xsd:schema>
    </types>
    
    <message name="createOrderInput">
        <part name="parameters" element="tns:createOrderRequest"/>
    </message>
    <message name="createOrderOutput">
        <part name="parameters" element="tns:createOrderResponse"/>
    </message>
    
    <portType name="OrderServicePortType">
        <operation name="createOrder">
            <input message="tns:createOrderInput"/>
            <output message="tns:createOrderOutput"/>
        </operation>
    </portType>
    
    <binding name="OrderServiceBinding" type="tns:OrderServicePortType">
        <soap:binding style="document" transport="http://schemas.xmlsoap.org/soap/http"/>
        <operation name="createOrder">
            <soap:operation soapAction="urn:OrderService#createOrder" style="document"/>
            <input>
                <soap:body use="literal"/>
            </input>
            <output>
                <soap:body use="literal"/>
            </output>
        </operation>
    </binding>
    
    <service name="OrderService">
        <port name="OrderServicePort" binding="tns:OrderServiceBinding">
            <soap:address location="' . $this->generateUrl('soap_orders', [], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL) . '"/>
        </port>
    </service>
</definitions>';

        $response = new Response($wsdl);
        $response->headers->set('Content-Type', 'application/xml');
        return $response;
    }
}