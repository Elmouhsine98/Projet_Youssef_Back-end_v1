<?php

namespace App\Filter;

use ApiPlatform\Doctrine\Orm\Filter\AbstractFilter;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Component\Serializer\NameConverter\NameConverterInterface;
use ReflectionClass;

class RecursiveSearchFilter extends AbstractFilter
{
    public function __construct(
        ManagerRegistry $managerRegistry,
        LoggerInterface $logger = null,
        ?array $properties = null,
        NameConverterInterface $nameConverter = null
    ) {
        parent::__construct($managerRegistry, $logger, $properties, $nameConverter);
    }

    protected function filterProperty(
        string $property,
        $value,
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        Operation $operation = null,
        array $context = []
    ): void {
        $rangePattern = '/\[(lt|gt|lte|gte|between)\]$/';

        if ($property === 'productPrice.price' || $property === 'child.productPrice.price') {
            return;
        }

        if (preg_match($rangePattern, $property)) {
            return;
        }

        // if (strpos($property, '[') !== false && strpos($property, ']') !== false) {
        //     return;
        // }

        if (!$this->isPropertyEnabled($property, $resourceClass)) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0];
        $metadata = $this->getClassMetadata($resourceClass);

        // Handle nested properties
        $properties = explode('.', $property);
        $currentAlias = $alias;

        foreach ($properties as $propertyPart) {
            if (in_array($propertyPart, $metadata->getAssociationNames())  && $propertyPart !== 'parent') {
                $association = $metadata->getAssociationTargetClass($propertyPart);
                $joinAlias = $queryNameGenerator->generateJoinAlias($propertyPart);
                if (!$this->isAlreadyJoined($queryBuilder, $joinAlias)) {
                    $queryBuilder->leftJoin(sprintf('%s.%s', $currentAlias, $propertyPart), $joinAlias);
                    // dd($properties);
                }
                $currentAlias = $joinAlias;
                $metadata = $this->getClassMetadata($association);
            } else {
                // dd($metadata->hasField($propertyPart) || $propertyPart === 'parent');
                $field = sprintf('%s.%s', $currentAlias, $propertyPart);
                if ($metadata->hasField($propertyPart) || $propertyPart === 'parent') {
                    $fieldType = $metadata->getTypeOfField($propertyPart);

                    //%---------------------------------------
                    //% Exclude the fields with type date
                    //%---------------------------------------
                    if (in_array($fieldType, ['date', 'datetime', 'datetime_immutable', 'date_immutable']) && gettype($value) === "array") {
                        return;
                    }
                    // dd($field);
                    //% use NULL / NOT NULL / NOT EMPTY
                    if (strtoupper($value) === 'NULL') {
                        $queryBuilder->andWhere(sprintf('%s IS NULL', $field));
                    } elseif (strtoupper($value) === 'NOT NULL') {
                        $queryBuilder->andWhere(sprintf('%s IS NOTNULL', $field));
                    } elseif (strtoupper($value) === 'NOTEMPTY') {
                        $queryBuilder->andWhere(sprintf('%s IS NOT EMPTY', $field));
                        //% apply equale instead of LIKE
                    } elseif (in_array($fieldType, ['integer', 'smallint', 'bigint']) || $propertyPart === "code") {
                        $queryBuilder->andWhere(sprintf('%s = :%s', $field, $this->normalizeParameterName($property)))
                            ->setParameter($this->normalizeParameterName($property), $value);
                    } else {
                        // $queryBuilder->andWhere(sprintf('%s LIKE :%s', $field, $this->normalizeParameterName($property)))
                        //     ->setParameter($this->normalizeParameterName($property), '%' . $value . '%');
                        // NEW:
                        $paramBase = $this->normalizeParameterName($property);

                        if ($propertyPart === 'ingredients' && is_string($value)) {
                            // Use LOWER(field) to be case-insensitive (DB collation handles accents)
                            $this->addFlexibleIngredientsPredicate(
                                $queryBuilder,
                                sprintf('LOWER(%s)', $field),
                                $paramBase,
                                (string) $value
                            );
                        } else {
                            // default for other string fields
                            $queryBuilder->andWhere(sprintf('%s LIKE :%s', $field, $paramBase))
                                ->setParameter($paramBase, '%' . $value . '%');
                        }
                    }
                } else {
                    $this->logger->warning(sprintf('Property "%s" does not exist on resource "%s"', $property, $resourceClass));
                }
            }
        }
    }

    private function isAlreadyJoined(QueryBuilder $queryBuilder, string $joinAlias): bool
    {
        foreach ($queryBuilder->getDQLPart('join') as $joins) {
            foreach ($joins as $join) {
                if ($join->getAlias() === $joinAlias) {
                    return true;
                }
            }
        }
        return false;
    }

    private function normalizeParameterName(string $property): string
    {
        return str_replace('.', '_', $property);
    }

    public function getDescription(string $resourceClass): array
    {
        $reflectionClass = new ReflectionClass($resourceClass);
        $properties = $reflectionClass->getProperties();

        $description = [];
        foreach ($properties as $property) {
            $description[$property->getName()] = [
                'property' => $property->getName(),
                'type' => 'string',
                'required' => false,
                'description' => 'Search filter for ' . $property->getName(),
            ];
        }

        return $description;
    }

    protected function isPropertyEnabled(string $property, string $resourceClass): bool
    {
        return true;
    }

    private function normalizeText(string $s): string
    {
        $s = mb_strtolower($s);                                   // case-insensitive
        $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s) ?? '';  // remove punctuation
        $s = preg_replace('/\s+/u', ' ', $s) ?? '';
        return trim($s);
    }

    /** Tokenize & drop French/common stop-words */
    private function tokenize(string $q): array
    {
        $q = $this->normalizeText($q);
        if ($q === '') return [];

        $tokens = explode(' ', $q);
        $stop = [
            'le',
            'la',
            'les',
            'un',
            'une',
            'des',
            'de',
            'du',
            'au',
            'aux',
            'et',
            'ou',
            'a',
            'à',
            'pour',
            'avec',
            'sans',
            'sur',
            'dans',
            'par',
            'en',
            'd',
            'l',
            'the',
            'and',
            'of'
        ];

        return array_values(array_filter($tokens, function ($t) use ($stop) {
            return $t !== '' && mb_strlen($t) >= 2 && !in_array($t, $stop, true);
        }));
    }

    /**
     * Build a flexible predicate for LOWER(field) to match:
     *  - cleaned full phrase
     *  - tokens joined as phrase
     *  - AND of tokens
     *  - OR of single tokens
     */
    private function addFlexibleIngredientsPredicate(
        QueryBuilder $qb,
        string $field,                   // already something like "LOWER($alias.$prop)"
        string $propertyParamBase,
        string $rawValue
    ): void {
        $clean = $this->normalizeText($rawValue);
        $tokens = $this->tokenize($rawValue);

        $expr = $qb->expr();
        $orX  = $expr->orX();
        $params = [];

        // Variant A: full cleaned phrase
        if ($clean !== '') {
            $param = $propertyParamBase . '_full';
            $orX->add(sprintf('%s LIKE :%s', $field, $param));
            $params[$param] = '%' . $clean . '%';
        }

        // Variant B: tokens joined ("rose damascena")
        if (!empty($tokens)) {
            $joined = implode(' ', $tokens);
            if ($joined !== $clean) {
                $param = $propertyParamBase . '_joined';
                $orX->add(sprintf('%s LIKE :%s', $field, $param));
                $params[$param] = '%' . $joined . '%';
            }

            // Variant C: AND of tokens (every token must appear)
            $andX = $expr->andX();
            foreach ($tokens as $i => $t) {
                $p = $propertyParamBase . '_and_' . $i;
                $andX->add(sprintf('%s LIKE :%s', $field, $p));
                $params[$p] = '%' . $t . '%';
            }
            $orX->add($andX);

            // Variant D: OR of single tokens (at least one appears)
            $orTokens = $expr->orX();
            foreach ($tokens as $i => $t) {
                $p = $propertyParamBase . '_or_' . $i;
                $orTokens->add(sprintf('%s LIKE :%s', $field, $p));
                $params[$p] = '%' . $t . '%';
            }
            $orX->add($orTokens);
        }

        // Attach OR group
        if ($orX->count() > 0) {
            $qb->andWhere($orX);
            foreach ($params as $k => $v) {
                $qb->setParameter($k, $v);
            }
        }
    }
}
