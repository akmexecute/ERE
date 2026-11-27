@props([
    'agent' => null,
    'user' => null,
    'company' => null,
    'name' => null,
    'agentCode' => null,
    'licenseNumber' => null,
    'specialization' => null,
    'yearsExperience' => null,
    'averageRating' => null,
    'reviewsCount' => null,
    'activeListingsCount' => null,
    'closedDealsCount' => null,
    'isVerified' => false,
    'url' => null,
])

<x-ere.agent-card
    :agent="$agent"
    :user="$user"
    :company="$company"
    :name="$name"
    :agent-code="$agentCode"
    :license-number="$licenseNumber"
    :specialization="$specialization"
    :years-experience="$yearsExperience"
    :average-rating="$averageRating"
    :reviews-count="$reviewsCount"
    :active-listings-count="$activeListingsCount"
    :closed-deals-count="$closedDealsCount"
    :is-verified="$isVerified"
    :url="$url"
    {{ $attributes }}
/>

