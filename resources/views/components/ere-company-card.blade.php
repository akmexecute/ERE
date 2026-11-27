@props([
    'company' => null,
    'name' => null,
    'slug' => null,
    'logo' => null,
    'type' => null,
    'isVerified' => false,
    'activeListingsCount' => null,
    'branchesCount' => null,
    'agentsCount' => null,
    'city' => null,
    'accentColor' => null,
    'url' => null,
])

<x-ere.company-card
    :company="$company"
    :name="$name"
    :slug="$slug"
    :logo="$logo"
    :type="$type"
    :is-verified="$isVerified"
    :active-listings-count="$activeListingsCount"
    :branches-count="$branchesCount"
    :agents-count="$agentsCount"
    :city="$city"
    :accent-color="$accentColor"
    :url="$url"
    {{ $attributes }}
/>

