<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #231A15; line-height: 1.5;">
    <h2 style="color: #8F2D25;">Order Confirmed — {{ $order->order_number }}</h2>
    <p><strong>Customer:</strong> {{ $order->customer_name }} ({{ $order->customer_phone }})</p>
    @if($order->customer_email)
        <p><strong>Email:</strong> {{ $order->customer_email }}</p>
    @endif
    <p><strong>Total Paid:</strong> ₹{{ number_format($order->total_paise / 100, 2) }}</p>
    <p><strong>Ship to:</strong> {{ $order->shipping_address }}, {{ $order->city }}, {{ $order->state }} - {{ $order->pincode }} ({{ $order->country }})</p>
    <h3>Items</h3>
    <ul>
        @foreach($order->items as $item)
            <li>{{ $item->product_name }} ({{ $item->sku }}) × {{ $item->quantity }} — ₹{{ number_format($item->line_total_paise / 100, 2) }}</li>
        @endforeach
    </ul>
    @if($order->notes)
        <p><strong>Customer note:</strong> {{ $order->notes }}</p>
    @endif
</body>
</html>
