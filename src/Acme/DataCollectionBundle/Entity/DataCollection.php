<?php

namespace Acme\DataCollectionBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Oro\Bundle\EntityConfigBundle\Metadata\Annotation\Config;
use Oro\Bundle\EntityConfigBundle\Metadata\Annotation\ConfigField;
use Oro\Bundle\EntityExtendBundle\Entity\ExtendEntityInterface;
use Oro\Bundle\EntityExtendBundle\Entity\ExtendEntityTrait;

/**
 * Entité pour stocker les données collectées
 *
 * @ORM\Entity(repositoryClass="Acme\DataCollectionBundle\Entity\Repository\DataCollectionRepository")
 * @ORM\Table(name="acme_data_collection")
 * @Config(
 *      defaultValues={
 *          "entity"={"icon"="fa-database"},
 *          "ownership"={
 *              "owner_type"="NONE",
 *              "owner_field_name"="",
 *              "owner_column_name"=""
 *          },
 *          "security"={"type"="ACL", "group_name"="", "category"="acme_data_collection"},
 *          "activity"={"immutable"=true}
 *      }
 * )
 */
class DataCollection implements ExtendEntityInterface
{
    use ExtendEntityTrait;

    /**
     * @var int
     *
     * @ORM\Column(name="id", type="integer")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private $id;

    /**
     * @var string
     *
     * @ORM\Column(name="source", type="string", length=255)
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=10,
     *              "header"="Source"
     *          }
     *      }
     * )
     */
    private $source;

    /**
     * @var string
     *
     * @ORM\Column(name="data_type", type="string", length=100)
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=20,
     *              "header"="Type de données"
     *          }
     *      }
     * )
     */
    private $dataType;

    /**
     * @var string
     *
     * @ORM\Column(name="raw_data", type="text")
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=30,
     *              "header"="Données brutes"
     *          }
     *      }
     * )
     */
    private $rawData;

    /**
     * @var string
     *
     * @ORM\Column(name="processed_data", type="text", nullable=true)
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=40,
     *              "header"="Données traitées"
     *          }
     *      }
     * )
     */
    private $processedData;

    /**
     * @var string
     *
     * @ORM\Column(name="status", type="string", length=50)
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=50,
     *              "header"="Statut"
     *          }
     *      }
     * )
     */
    private $status = 'pending';

    /**
     * @var \DateTime
     *
     * @ORM\Column(name="collected_at", type="datetime")
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=60,
     *              "header"="Collecté le"
     *          }
     *      }
     * )
     */
    private $collectedAt;

    /**
     * @var \DateTime|null
     *
     * @ORM\Column(name="processed_at", type="datetime", nullable=true)
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=70,
     *              "header"="Traité le"
     *          }
     *      }
     * )
     */
    private $processedAt;

    /**
     * @var string|null
     *
     * @ORM\Column(name="error_message", type="text", nullable=true)
     * @ConfigField(
     *      defaultValues={
     *          "importexport"={
     *              "order"=80,
     *              "header"="Message d'erreur"
     *          }
     *      }
     * )
     */
    private $errorMessage;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->collectedAt = new \DateTime();
    }

    /**
     * Get id
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set source
     *
     * @param string $source
     * @return DataCollection
     */
    public function setSource($source)
    {
        $this->source = $source;

        return $this;
    }

    /**
     * Get source
     *
     * @return string
     */
    public function getSource()
    {
        return $this->source;
    }

    /**
     * Set dataType
     *
     * @param string $dataType
     * @return DataCollection
     */
    public function setDataType($dataType)
    {
        $this->dataType = $dataType;

        return $this;
    }

    /**
     * Get dataType
     *
     * @return string
     */
    public function getDataType()
    {
        return $this->dataType;
    }

    /**
     * Set rawData
     *
     * @param string $rawData
     * @return DataCollection
     */
    public function setRawData($rawData)
    {
        $this->rawData = $rawData;

        return $this;
    }

    /**
     * Get rawData
     *
     * @return string
     */
    public function getRawData()
    {
        return $this->rawData;
    }

    /**
     * Set processedData
     *
     * @param string $processedData
     * @return DataCollection
     */
    public function setProcessedData($processedData)
    {
        $this->processedData = $processedData;

        return $this;
    }

    /**
     * Get processedData
     *
     * @return string
     */
    public function getProcessedData()
    {
        return $this->processedData;
    }

    /**
     * Set status
     *
     * @param string $status
     * @return DataCollection
     */
    public function setStatus($status)
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Get status
     *
     * @return string
     */
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * Set collectedAt
     *
     * @param \DateTime $collectedAt
     * @return DataCollection
     */
    public function setCollectedAt($collectedAt)
    {
        $this->collectedAt = $collectedAt;

        return $this;
    }

    /**
     * Get collectedAt
     *
     * @return \DateTime
     */
    public function getCollectedAt()
    {
        return $this->collectedAt;
    }

    /**
     * Set processedAt
     *
     * @param \DateTime|null $processedAt
     * @return DataCollection
     */
    public function setProcessedAt($processedAt)
    {
        $this->processedAt = $processedAt;

        return $this;
    }

    /**
     * Get processedAt
     *
     * @return \DateTime|null
     */
    public function getProcessedAt()
    {
        return $this->processedAt;
    }

    /**
     * Set errorMessage
     *
     * @param string|null $errorMessage
     * @return DataCollection
     */
    public function setErrorMessage($errorMessage)
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    /**
     * Get errorMessage
     *
     * @return string|null
     */
    public function getErrorMessage()
    {
        return $this->errorMessage;
    }

    /**
     * Get string representation
     *
     * @return string
     */
    public function __toString()
    {
        return sprintf('%s - %s (%s)', $this->source, $this->dataType, $this->status);
    }
}