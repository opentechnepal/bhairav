@props(['data'])

@if($data->description)
    <meta name="description" content="{{ $data->description }}">
@endif
<meta name="robots" content="{{ $data->robots }}">
<link rel="canonical" href="{{ $data->canonical }}">

<meta property="og:site_name" content="{{ $shop->name }}">
<meta property="og:title" content="{{ $data->title }}">
@if($data->description)
    <meta property="og:description" content="{{ $data->description }}">
@endif
<meta property="og:url" content="{{ $data->canonical }}">
<meta property="og:type" content="{{ $data->ogType }}">
@if($data->ogImage)
    <meta property="og:image" content="{{ $data->ogImage }}">
@endif

<meta name="twitter:card" content="{{ $data->ogImage ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $data->title }}">
@if($data->description)
    <meta name="twitter:description" content="{{ $data->description }}">
@endif
@if($data->ogImage)
    <meta name="twitter:image" content="{{ $data->ogImage }}">
@endif

@stack('structured-data')
