<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Network IP Address</title>
    <style>
        .loading-section img{
            margin-top: 10%;
        }
        .loading-section{
            text-align: center;
        }
    </style>
</head>
<body>

<div>
    <div class="loading-section">
        <img src="{{asset('images/lg.gif')}}" alt="">
    </div>
</div>


<form action="{{route('shorten.url.redirect',[$short_url_id])}}" id="fetchIpForm" style="display: none" method="post">
    @csrf
    @method('put')

    <input type="hidden" name="ip_address" id="ipAddress">
    <input type="hidden" name="contact_id" value="{{$contact_id}}">

</form>

<script>
    // Function to fetch IP address from an external API
    function fetchIPAddress() {
        fetch('https://api.ipify.org?format=json')
            .then(response => response.json())
            .then(data => {
                document.getElementById('ipAddress').value  = data.ip;
                document.getElementById("fetchIpForm").submit();

            })
            .catch(error => {
                location.href='{{route('home')}}'
            });
    }

    // Call the function when the page loads
    window.onload = fetchIPAddress;
</script>
</body>
</html>
