@extends('admin.layouts.app')
@section('page', 'Service Slip')
@section('content')
<section>
    <div class="row">
        <div class="col-sm-12">
            <div class="search__filter">
                <div class="row align-items-center justify-content-between">
                    <div class="col">
                        @if (Session::has('message'))
                        <div class="alert alert-success" role="alert">
                            {{ Session::get('message') }}
                        </div>
                        @endif
                    </div>                    
                    <div class="col-auto">
                        <a class="btn btn-sm btn-outline-success" href="{{ route('admin.service-slip.add') }}">Add New</a>
                    </div>
                    <div class="col-auto">
                        <form action="" id="searchForm">
                            <div class="row g-3 align-items-center">
                                <div class="col-auto">
                                    <input type="search" id="term" name="term" class="form-control" placeholder="Search here.." value="{{$term}}"  autocomplete="off">
                                </div>                                
                                <input type="submit" hidden />
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="filter">
                <div class="row align-items-center justify-content-between">
                    <div class="col">                                                        
                        <div class="col-auto">
                            
                        </div>                            
                    </div>
                    <div class="col-auto">                            
                        <p>{{$total}} Items</p>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
            <table class="table table-sm table-hover ledger">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Voucher No</th>
                        <th>Store</th>
                        <th>Item Name</th>
                        <th>Amount</th>
                        <th>Download</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $index => $item)                    
                    <tr>                        
                        <td>{{ date('d/m/Y', strtotime($item->entry_date)) }}</td>
                        <td>{{ $item->voucher_no }}</td>
                        <td>
                            <p class="small text-muted mb-1">
                               
                                @if (!empty($item->store->bussiness_name))
                                <span>{{$item->store->bussiness_name}}</span>
                                @else
                                <span>{{$item->store->store_name}}</span>
                                @endif
                            </p>
                        </td>
                        <td>{{ $item->item_name }}</td>
                        <td>{{ $item->amount }}</td>
                        <td>
                            <a href="{{ route('admin.service-slip.pdf', $item->id) }}" class="btn btn-sm btn-outline-primary">PDF</a>
                            <a href="#" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#Edit_data{{$item->id}}">EDIT</a>
                            <div class="modal fade" id="Edit_data{{$item->id}}" tabindex="-1" aria-labelledby=""
                            aria-hidden="true">
                                <div class="modal-dialog modal-md"> <!-- Added modal-lg for large modal -->
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            Voucher No <strong>({{ $item->voucher_no }})</strong>
                                        </div>
                                        <form action="{{route('admin.service-slip.update')}}" method="POST"> <!-- Add form action and method here -->
                                        @csrf <!-- Include CSRF token for security if needed -->
                                            <div class="modal-body">
                                                 <!-- Select Dropdown -->
                                                <div class="form-group">
                                                    <label>Store</label>
                                                    <select class="form-control" name="store_id">
                                                        @foreach($stores as $value)
                                                        <option value="{{$value->id}}" {{$value->id==$item->store_id?"selected":""}}>{{$value->bussiness_name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label for="">Amount <span class="text-danger">*</span></label>
                                                    <input type="text" value="{{ $item->amount }}" pattern="^\d*(\.\d{0,2})?$" maxlength="10" name="amount" class="form-control" onkeypress="validateNum(event)" placeholder="Enter amount ... " autocomplete="off" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <input type="hidden" name="id" value="{{$item->id}}">
                                                <input type="hidden" name="voucher_no" value="{{$item->voucher_no}}">
                                                <button type="submit" class="btn btn-sm btn-outline-success">Save changes</button> <!-- Submit button -->
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align: center">No data found</td></tr>
                    @endforelse
                </tbody>
            </table>  
        </div>
              {{$data->links('pagination::bootstrap-4')}}           

        </div>       
    </div>
</section>

@endsection

@section('script')
<script>
    $(document).ready(function(){
        $('div.alert').delay(3000).slideUp(300);
    })

    $('input[type=search]').on('search', function () {
        // search logic here
        // this function will be executed on click of X (clear button)
        $('#searchForm').submit();
    });
    function validateNum(evt) {
        var theEvent = evt || window.event;

        // Handle paste
        if (theEvent.type === 'paste') {
            key = event.clipboardData.getData('text/plain');
        } else {
        // Handle key press
            var key = theEvent.keyCode || theEvent.which;
            key = String.fromCharCode(key);
        }
        var regex = /[0-9]|\./;
        if( !regex.test(key) ) {
            theEvent.returnValue = false;
            if(theEvent.preventDefault) theEvent.preventDefault();
        }
    }
</script>
@endsection