<!DOCTYPE html>
<html>
<head>
    <title>Redirecting to eSewa...</title>
</head>
<body onload="document.getElementById('esewa-form').submit()">
    <p>Redirecting to eSewa...</p>
    <form id="esewa-form" action="{{ $action }}" method="POST">
        @foreach($fields as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
    </form>
</body>
</html>
