<!doctype html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #231A15; line-height: 1.5;">
    <h2 style="color: #8F2D25;">New Website Enquiry (#{{ $enquiry->id }})</h2>
    <p><strong>Type:</strong> {{ $enquiry->type }}</p>
    <p><strong>Name:</strong> {{ $enquiry->customer_name }}</p>
    <p><strong>Contact:</strong> {{ $enquiry->contact }}</p>
    @if($enquiry->product)
        <p><strong>Product:</strong> {{ $enquiry->product->name }} ({{ $enquiry->product->sku }})</p>
    @endif
    @if($enquiry->product_type)
        <p><strong>Product type:</strong> {{ $enquiry->product_type }}</p>
    @endif
    @if($enquiry->preferred_size)
        <p><strong>Preferred size:</strong> {{ $enquiry->preferred_size }}</p>
    @endif
    @if($enquiry->quantity)
        <p><strong>Quantity:</strong> {{ $enquiry->quantity }}</p>
    @endif
    @if($enquiry->subject)
        <p><strong>Subject:</strong> {{ $enquiry->subject }}</p>
    @endif
    @if($enquiry->customisation_notes)
        <p><strong>Customisation:</strong> {{ $enquiry->customisation_notes }}</p>
    @endif
    @if($enquiry->message)
        <p><strong>Message:</strong> {{ $enquiry->message }}</p>
    @endif
    <hr style="border: none; border-top: 1px solid #E2D7C6; margin: 20px 0;">
    <p style="font-size: 12px; color: #5C493E;">View and manage this lead in your Filament admin panel.</p>
</body>
</html>
