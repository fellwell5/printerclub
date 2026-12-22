function escapeHtml(value){
    return $("<div>").text(value === null ? "" : value).html();
}
function createItem(i){
    return '<div class="menu-item">'+
        '<div class="detail">'+
            '<div>'+
                '<p>'+escapeHtml(i.datetime)+'</p>'+
                '<strong>'+((i.from_name === null || i.from_name == "printerclub") ? escapeHtml(window.printerclub.intl.guest) : escapeHtml(i.from_name))+' @ '+escapeHtml(i.printer_name)+'</strong>'+
                '<p><span>'+escapeHtml((i.description !== null) ? i.description : i.printed)+'</span></p>'+
            '</div>'+
        '</div>'+
    '</div>';
}
window.page_number = 0;
function loadMore(){
    $("#loadMore").toggleClass("btn-primary btn-secondary").attr("disabled", "disabled").html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>');
    $.get( "/api/printjob", { page: window.page_number}, function( data ){
        console.log("Page: "+data.page+" - Printjobs: "+data.printjobs.length);
        window.page_number = data.page + 1;
        if(data.printjobs.length == data.limit && data.printjobs.length > 0){
            $("#loadMore").toggleClass("btn-primary btn-secondary").removeAttr("disabled").html(window.printerclub.intl.loadMore+"...");
        }else{
            $("#loadMore").html(window.printerclub.intl.noMoreEntries);
        }
        
        var append = '';
        var lastday = '';
        $.each( data.printjobs, function( key, value ) {
            if(lastday != value.fancydays){
                if(append != ''){
                    append += '</div></div>';
                }
                append += '<div class="section mt-3"><div class="section-title">'+value.fancydays+'</div><div class="job-list">';
                lastday = value.fancydays;
            }
            append += createItem(value);
        });
        $("#jobContainer").append(append+'</div>');
    }, "json");
}
function loadItemLimit(limit = 5){
    $.get( "/api/printjob", { page: window.page_number, limit: limit}, function( data ){
        console.log("Page: "+data.limit+" - Printjobs: "+data.printjobs.length);
        
        var html = '<div class="job-list">';
        $.each( data.printjobs, function( key, value ) {
            html += createItem(value);
        });
        $("#jobContainer").html(html+'</div>');
    }, "json");
}