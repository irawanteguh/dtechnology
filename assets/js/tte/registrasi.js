datakaryawan();

$('#searchdatakaryawan').on('input search', filterdatakaryawan).on('keydown', function (event) {
    if (event.key === 'Enter') {
        event.preventDefault();
        filterdatakaryawan();
    }
});

function filterdatakaryawan(){
    const search = $('#searchdatakaryawan').val().trim().toLocaleLowerCase();
    $('#resultmasterkaryawan > tr').each(function () {
        const text = $(this).children('td').slice(0, 4).text().toLocaleLowerCase();
        $(this).toggle(text.includes(search));
    });
}

function checkregistrationid(btn){
    const button = $(btn);
    if (button.attr('aria-disabled') === 'true') return;
    button.attr('aria-disabled', 'true');
    $.ajax({
        url: url + 'index.php/tte/registrasi/checkregistrationid',
        method: 'POST',
        dataType: 'json',
        data: {userid: button.attr('data-userid')},
        success: function(data){
            toastr[data.responHead](data.responDesc, 'Registration ID');
            if (data.responCode === '00') datakaryawan();
        },
        error: function(){
            toastr.error('Registration ID gagal diperiksa. Silakan coba kembali.');
        },
        complete: function(){ button.removeAttr('aria-disabled'); }
    });
}

$('#modal-registerusertilaka').on('shown.bs.modal', function (e) {
    $('#btnregistrasiusertilaka').prop('disabled', true);
    $('#checkboxsyarattilaka').prop('checked', false);
});

$('#modal-reenroll').on('shown.bs.modal', function (e) {
    $('#btnregistrasiusertilakareenroll').prop('disabled', true);
    $('#checkboxsyarattilakareenroll').prop('checked', false);
});

$('#modal-edituser').on('hidden.bs.modal', function (e) {
    if (Dropzone.instances.length > 0) {
        Dropzone.instances.forEach(dz => dz.destroy());
    }
    Dropzone.autoDiscover = false;
    datakaryawan();
});

$('#modal-adduser').on('hidden.bs.modal', function (e) {
    if (Dropzone.instances.length > 0) {
        Dropzone.instances.forEach(dz => dz.destroy());
    }
    Dropzone.autoDiscover = false;
    datakaryawan();
});

$('#checkboxsyarattilaka').change(function() {
    if(this.checked) {
        $('#btnregistrasiusertilaka').prop('disabled', false);
    } else {
        $('#btnregistrasiusertilaka').prop('disabled', true);
    }
});

$('#checkboxsyarattilakareenroll').change(function() {
    if(this.checked) {
        $('#btnregistrasiusertilakareenroll').prop('disabled', false);
    } else {
        $('#btnregistrasiusertilakareenroll').prop('disabled', true);
    }
});

function getdata(btn){
    var userid         = btn.attr("data-userid");
    var nik            = btn.attr("data-nik");
    var nama           = btn.attr("data-nama");
    var namaktp        = btn.attr("data-namaktp");
    var noktp          = btn.attr("data-noktp");
    var email          = btn.attr("data-email");
    var useridentifier = btn.attr("data-useridentifier");

	$(":hidden[name='userid-edit']").val(userid);
    $(":hidden[name='userid-registrasi']").val(userid);
    $(":hidden[name='useridentifier']").val(useridentifier);
    $(":hidden[name='useridentifier-reenroll']").val(useridentifier);

    $("input[name='nikrs-edit']").val(nik);
    $("input[name='namakaryawan-edit']").val(nama);
	
    if(namaktp==="null"){
        $("input[name='namaktp-edit']").val(nama);
    }else{
        $("input[name='namaktp-edit']").val(namaktp);
    }

    if(noktp==="null"){
        $("input[name='noktp-edit']").val("");
    }else{
        $("input[name='noktp-edit']").val(noktp);
    }
	if(email==="null"){
        $("input[name='email-edit']").val("");
    }else{
        $("input[name='email-edit']").val(email);
    }

    var myDropzone = new Dropzone("#file_doc", {
        url             : url + "index.php/tilaka/registrasi/uploadktp?userid="+userid,
        acceptedFiles   : '.jpeg',
        paramName       : "file",
        dictDefaultMessage: "Drop files here or click to upload",
        maxFiles        : 1,
        maxFilesize     : 2,
        addRemoveLinks  : true,
        autoProcessQueue: true,
        accept: function(file, done) {
            done();
        }
    });
};

function certificatestatus(btn){
    var userid         = $(btn).attr("data-userid");
    var useridentifier = $(btn).attr("data-useridentifier");
    var registerid     = $(btn).attr("data-registerid");
    $.ajax({
        url       : url+"index.php/tte/registrasi/certificatestatus",
        data      : {userid:userid,useridentifier:useridentifier,registerid:registerid},
        method    : "POST",
        dataType  : "JSON",
        cache     : false,
        beforeSend: function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
        },
        success:function(data){
            toastr.clear();
            var result = data.responResult;

            if(result['success']){
                
                if(result['status']===0){
                    showAlert(
                        "For Your Information",
                        result['message']['info'],
                        "info",
                        "Please Check Again",
                        "btn btn-info"
                    );
                };

                if(result['status']===1){
                    showAlert(
                        "For Your Information",
                        result['message']['info'],
                        "info",
                        "Please Check Again",
                        "btn btn-info"
                    );
                };

                if(result['status']===3){
                    showAlert(
                        "For Your Information",
                        "Message : "+result['data'][0]['status']+"<br>Serial Number : "+result['data'][0]['serialnumber']+"<br>Expired Date : "+result['data'][0]['expiry_date'],
                        "success",
                        "Yeah, got it!",
                        "btn btn-success"
                    );
                };
    
                if(result['status']===4){
                    showAlert(
                        "For Your Information",
                        "Message : "+result['message']['info']+"<br>Please re-register",
                        "error",
                        "Please Try Again",
                        "btn btn-danger"
                    );
                };
            }else{
                showAlert(
                    "For Your Information",
                    result['message']['info'],
                    "error",
                    "Please Try Again",
                    "btn btn-danger"
                );
            }
        },
        complete: function () {
			datakaryawan();
		},
        error: function(xhr, status, error) {
            showAlert(
                "I'm Sorry",
                "<b>"+error+"</b>",
                "error",
                "Please Try Again",
                "btn btn-danger"
            );
		}
    });
    return false;
};

function activequicksign(btn){
    var email          = $(btn).attr("data-email");
    var useridentifier = $(btn).attr("data-useridentifier");
    var registerid     = $(btn).attr("data-registerid");
    $.ajax({
        url       : url+"index.php/tte/registrasi/activequicksign",
        data      : {email:email,useridentifier:useridentifier},
        method    : "POST",
        dataType  : "JSON",
        cache     : false,
        beforeSend: function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
        },
        success:function(data){
            toastr.clear();
            var result = data.responResult;

            if(result['success']){
                window.location.href = result['auth_response'][0]['url']+"&redirect_url=" + url + "index.php/tte/registrasi?register_id="+registerid;
            }else{
                let alertType  = "error";
                let alertBtn   = "btn btn-danger";
                let alertTitle = "Error";

                if(
                    result.success === false &&
                    result.message &&
                    result.message.toLowerCase().includes("masih memiliki auth aktif")
                ) {
                    alertType  = "info";
                    alertBtn   = "btn btn-info";
                    alertTitle = "For Your Information";
                }

                showAlert(
                    alertTitle,
                    result.message,
                    alertType,
                    "Please Try Again",
                    alertBtn
                );

            }
        },
        complete: function () {
			datakaryawan();
		},
        error: function(xhr, status, error) {
            showAlert(
                "I'm Sorry",
                "<b>"+error+"</b>",
                "error",
                "Please Try Again",
                "btn btn-danger"
            );
		}
    });
    return false;
};

function regquicksign(btn){
    var email          = $(btn).attr("data-email");
    var useridentifier = $(btn).attr("data-useridentifier");
    $.ajax({
        url       : url+"index.php/tte/registrasi/regquicksign",
        data      : {email:email,useridentifier:useridentifier},
        method    : "POST",
        dataType  : "JSON",
        cache     : false,
        beforeSend: function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
        },
        success:function(data){
            toastr.clear();
            var result = data;

            showAlert(
                "For Your Information",
                result['responDesc'],
                result['responHead'],
                "Please Check Again",
                "btn btn-info"
            );
        },
        complete: function () {
			datakaryawan();
		},
        error: function(xhr, status, error) {
            showAlert(
                "I'm Sorry",
                "<b>"+error+"</b>",
                "error",
                "Please Try Again",
                "btn btn-danger"
            );
		}
    });
    return false;
};

function submittemplatequicksign(btn){
    var email          = $(btn).attr("data-email");
    var useridentifier = $(btn).attr("data-useridentifier");
    var nik            = $(btn).attr("data-nik");
    $.ajax({
        url       : url+"index.php/tte/registrasi/submittemplatequicksign",
        data      : {email:email,useridentifier:useridentifier,nik:nik},
        method    : "POST",
        dataType  : "JSON",
        cache     : false,
        beforeSend: function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
        },
        success:function(data){
            toastr.clear();
            var result = data;

            showAlert(
                "For Your Information",
                result['responDesc'],
                result['responHead'],
                "Please Check Again",
                "btn btn-info"
            );
        },
        complete: function () {
			datakaryawan();
		},
        error: function(xhr, status, error) {
            showAlert(
                "I'm Sorry",
                "<b>"+error+"</b>",
                "error",
                "Please Try Again",
                "btn btn-danger"
            );
		}
    });
    return false;
};

function datakaryawan(){
    const tilakaReady = $("#tablemasterkaryawan").attr('data-tilaka-ready') === '1';
    $.ajax({
        url        : url+"index.php/tte/registrasi/datakaryawan",
        data       : {search:''},
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: true,
        beforeSend : function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
            $("#resultmasterkaryawan").html("");
        },
        success:function(data){
            toastr.clear();
            var tableresult = "";
            var color       = ['danger','warning','success','primary'];

            if(data.responCode==="00"){
                var result = data.responResult;

                for(var i in result){
                    var randomIndex = Math.floor(Math.random() * color.length);
                    var randomColor = color[randomIndex];
                    var statususer  = "<td><div class='badge badge-light-success fw-bolder'></div></td>";
                    var btnaction   = "";

                    getvariabel =   "data-userid='"+result[i].USER_ID+"'"+
                                    "data-nik='"+result[i].NIK+"'"+
                                    "data-nama='"+result[i].NAME+"'"+
                                    "data-namaktp='"+result[i].NAME_IDENTITY+"'"+
                                    "data-noktp='"+result[i].IDENTITY_NO+"'"+
                                    "data-useridentifier='"+result[i].USER_IDENTIFIER+"'"+
                                    "data-registerid='"+result[i].REGISTER_ID+"'"+
                                    "data-issueid='"+result[i].ISSUE_ID+"'"+
                                    "data-email='"+result[i].EMAIL+"'";

                    btnedit                    = "<a class='dropdown-item btn btn-sm' data-bs-toggle='modal' data-bs-target='#modal-edituser' "+getvariabel+" onclick='getdata($(this));'><i class='bi bi-pencil'></i> Perbaharui Data</a>";
                    btnpengajuan               = "<a class='dropdown-item btn btn-sm' data-bs-toggle='modal' data-bs-target='#modal-registerusertilaka' "+getvariabel+" onclick='getdata($(this));'><i class='bi bi-person-add'></i> Pengajuan</a>";
                    btnrevoke                  = "<a class='dropdown-item btn btn-sm' data-bs-toggle='modal' data-bs-target='#modal-revoke' "+getvariabel+" onclick='getdata($(this));'><i class='fa-solid fa-user-slash text-danger'></i> Revoke</a>";
                    btnreenroll                = "<a class='dropdown-item btn btn-sm' data-bs-toggle='modal' data-bs-target='#modal-reenroll' "+getvariabel+" onclick='getdata($(this));' title='Re Enroll'><i class='fa-solid fa-user-clock text-success'></i> Re Enroll</a>";
                    btncheckstatus             = "<a class='dropdown-item btn btn-sm' "+getvariabel+" onclick='certificatestatus(this)'><i class='fa-solid fa-circle-check text-success'></i> Check Status</a>";
                    btnverifpengajuan          = "<a class='dropdown-item btn btn-sm' href='"+tilakabaseurl+"personal-webview/guide?request_id="+result[i].REGISTER_ID+"&redirect_url="+url+"index.php/tte/registrasi'><i class='bi bi-person-bounding-box'></i> Liveness</a>";
                    btnappcertificate          = "<a class='dropdown-item btn btn-sm' href='"+tilakabaseurl+"personal-webview/link-account?setting=1&channel_id="+clientidtilaka+"&request_id="+result[i].REGISTER_ID+"&redirect_url="+url+"index.php/tte/registrasi'><i class='bi bi-shield-check'></i> Activation</a>";
                    btnappcertificatereenrolll = "<a class='dropdown-item btn btn-sm' href='"+tilakabaseurl+"personal-webview/link-account?setting=1&channel_id="+clientidtilaka+"&issue_id="+result[i].ISSUE_ID+"&redirect_url="+url+"index.php/tte/registrasi'><i class='bi bi-shield-check'></i> Activation Re Enroll</a>";
                    btnapprevoke               = "<a class='dropdown-item btn btn-sm' href='"+tilakabaseurl+"personal-webview/kyc/revoke?revoke_id="+result[i].REVOKE_ID+"&redirect_url="+url+"index.php/tte/registrasi' title='Revoke Approval'><i class='bi bi-person-bounding-box'></i> Liveness</a>";
                    btngantimfa                = "<a class='dropdown-item btn btn-sm' href='"+tilakabaseurl+"personal-webview/login?setting=2&tilaka_name="+result[i].USER_IDENTIFIER+"&redirect_url="+url+"index.php/tte/registrasi&channel_id="+clientidtilaka+"'><i class='fa-solid fa-arrows-spin text-primary'></i> Change MFA</a>";
                    btnverifikasienroll        = "<a class='dropdown-item btn btn-sm' href='"+tilakabaseurl+"personal-webview/kyc/re-enroll?issue_id="+result[i].ISSUE_ID+"&redirect_url="+url+"index.php/tte/registrasi'><i class='bi bi-person-bounding-box'></i> Liveness</a>";
                    btnactivequicksign         = "<a class='dropdown-item btn btn-sm' "+getvariabel+" onclick='activequicksign(this)'><i class='fa-solid fa-circle-check text-success'></i> Activation Quick Sign</a>";
                    btnsubmitregquicksign      = "<a class='dropdown-item btn btn-sm' "+getvariabel+" onclick='regquicksign(this)'><i class='bi bi-send text-info'></i> Register Quick Sign</a>";
                    btnsubmittemplatequicksign = "<a class='dropdown-item btn btn-sm' "+getvariabel+" onclick='submittemplatequicksign(this)'><i class='bi bi-send text-info'></i> Submit Template Quick Sign</a>";

                    if(result[i].REGISTER_ID===null){
                        if(result[i].REASON_CODE==="3"){
                            statususer ="<td><div class='badge badge-light-danger fw-bolder'>Data belum lengkap</div><div class='badge badge-light-danger fw-bolder'>Register Id expired</div><div class='small'>Silakan Melakukan Melengkapi No KTP, Email dan Upload KTP</div></td>";
                            btnaction = btnedit;
                        }else{
                            statususer ="<td><div class='badge badge-light-danger fw-bolder'>Data belum lengkap</div><div class='small'>Silakan Melakukan Melengkapi No KTP, Email dan Upload KTP</div></td>";
                            btnaction = btnedit;
                        }
                    }

                    if(result[i].REGISTER_ID===null && result[i].IDENTITY_NO!=null && result[i].EMAIL!=null && result[i].IMAGE_IDENTITY==="Y"){
                        statususer ="<td><div class='badge badge-light-success fw-bolder'>Data lengkap</div><div class='small'>Silakan Melakukan Pengajuan Sertifikat Tanda Tangan Elektronik</div></td>";
                        btnaction = btnedit+btnpengajuan;
                    }

                    if(result[i].REGISTER_ID!=null && result[i].CERTIFICATE===null){
                        statususer ="<td><div class='badge badge-light-success fw-bolder'>Pengajuan berhasil</div><div class='small'>Silakan Melakukan face recognition / Liveness</div></td>";
                        btnaction = btnverifpengajuan + "<a class='dropdown-item btn btn-sm' role='button' "+getvariabel+" onclick='checkregistrationid(this)'><i class='bi bi-search'></i> Cek Registration ID</a>";
                    }


                    if(result[i].CERTIFICATE==="0" && result[i].USER_IDENTIFIER!=null && result[i].REVOKE_ID===null && String(result[i].status_expdate)==="1"){
                        statususer ="<td><div class='badge badge-light-danger fw-bolder'>Sertifikat Expired</div><div class='small'>Silakan Melakukan Pengajuan Kembali</div></td>";
                        btnaction = btncheckstatus+btnreenroll;
                    }

                    if(result[i].CERTIFICATE==="0" &&  result[i].USER_IDENTIFIER===null && result[i].REVOKE_ID===null){
                        statususer = "<td><div class='badge badge-light-info fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'></div></td>";
                    }

                    if(result[i].CERTIFICATE==="0" && result[i].REVOKE_ID!=null && result[i].CERTIFICATE_INFO==="Request Revoke"){
                        statususer = "<td><div class='badge badge-light-danger fw-bolder'>Account Sudah Di "+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Mohon Menunggu Silakan Lakukan Pengecekan Secara Berkala</div></td>";
                        btnaction = btnreenroll;
                    }

                    if(result[i].CERTIFICATE==="0" && result[i].REVOKE_ID!=null && result[i].CERTIFICATE_INFO==="Revoke"){
                        statususer = "<td><div class='badge badge-light-danger fw-bolder'>Account Sudah Di "+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Silakan Melakukan Pengajuan Re Enroll</div></td>";
                        btnaction = btnreenroll;
                    }

                    if(result[i].CERTIFICATE==="0" && result[i].REVOKE_ID===null && result[i].ISSUE_ID!=null && result[i].REASON_CODE==='3'){
                        statususer = "<td><div class='badge badge-light-danger fw-bolder'>Issue Id Expired</div><div class='small'>Silakan Melakukan Pengajuan Re Enroll Kembali</div></td>";
                        btnaction  = btnreenroll;
                    }

                    if(result[i].CERTIFICATE==="1" && result[i].REVOKE_ID===null && result[i].ISSUE_ID===null){
                        statususer = "<td><div class='badge badge-light-info fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Mohon Menunggu Silakan Lakukan Pengecekan Secara Berkala</div></td>";
                        btnaction  = btncheckstatus;
                    }

                    if(result[i].CERTIFICATE==="1" && result[i].REVOKE_ID===null && result[i].ISSUE_ID!=null){
                        statususer = "<td><div class='badge badge-light-info fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Mohon Menunggu Silakan Lakukan Pengecekan Secara Berkala</div></td>";
                        btnaction  = btnverifikasienroll;
                    }

                    if(result[i].CERTIFICATE==="1" && result[i].REVOKE_ID!=null && result[i].ISSUE_ID!=null){
                        statususer = "<td><div class='badge badge-light-success fw-bolder'>Pengajuan Re Enroll Berhasil</div><div class='small'>Silakan Melakukan face recognition / Liveness</div></td>";
                        btnaction  = btnverifikasienroll;
                    }

                    if(result[i].CERTIFICATE==="1" && result[i].REVOKE_ID!=null && result[i].ISSUE_ID!=null && result[i].REASON_CODE==="0"){
                        statususer = "<td><div class='badge badge-light-info fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Mohon Menunggu Silakan Lakukan Pengecekan Secara Berkala</div></td>";
                        btnaction  = btncheckstatus;
                    }

                    if(result[i].CERTIFICATE==="1" && result[i].REVOKE_ID!=null && result[i].ISSUE_ID!=null && result[i].REASON_CODE==="1"){
                        statususer = "<td><div class='badge badge-light-danger fw-bolder me-4'>Gagal Dukcapil</div><div class='badge badge-light-info fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Mohon Menunggu Silakan Lakukan Pengecekan Secara Berkala</div></td>";
                        btnaction  = btncheckstatus;
                    }

                    if(result[i].CERTIFICATE==="2"){
                        statususer = "<td><div class='badge badge-light-success fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Silakan Melakukan Aktivasi</div></td>";
                        if(result[i].ISSUE_ID!=null){
                            btnaction  = btnappcertificatereenrolll;
                        }else{
                            btnaction  = btnappcertificate;
                        }
                    }

                    if(result[i].CERTIFICATE==="3" && result[i].REVOKE_ID===null && result[i].ISSUE_ID===null){
                        statususer = "<td><div class='badge badge-light-success fw-bolder'>Sertifikat "+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Active : "+(result[i].startactive ? result[i].startactive : "")+" Expired :"+(result[i].expireddate ? result[i].expireddate : "")+"</div></td>";
                        if(result[i].QUICK_SIGN==="N"){
                            btnaction  = btncheckstatus+btnrevoke+btngantimfa+btnsubmitregquicksign; 
                        }else{
                            if(result[i].QUICK_SIGN==="P"){
                                btnaction  = btncheckstatus+btnrevoke+btngantimfa+btnsubmittemplatequicksign; 
                            }else{
                                if(result[i].QUICK_SIGN==="T"){
                                    btnaction  = btncheckstatus+btnrevoke+btngantimfa+btnactivequicksign;
                                }else{
                                    btnaction  = btncheckstatus+btnrevoke+btngantimfa; 
                                }
                            }
                        }
                    }

                    if(result[i].CERTIFICATE==="3" && result[i].REVOKE_ID===null && result[i].ISSUE_ID!=null){
                        statususer = "<td><div class='badge badge-light-success fw-bolder'>Sertifikat "+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Active : "+(result[i].startactive ? result[i].startactive : "")+" Expired :"+(result[i].expireddate ? result[i].expireddate : "")+"</div></td>";
                        if(result[i].QUICK_SIGN==="N"){
                            btnaction  = btncheckstatus+btnrevoke+btngantimfa+btnsubmitregquicksign; 
                        }else{
                            if(result[i].QUICK_SIGN==="P"){
                                btnaction  = btncheckstatus+btnrevoke+btngantimfa+btnsubmittemplatequicksign; 
                            }else{
                                if(result[i].QUICK_SIGN==="T"){
                                    btnaction  = btncheckstatus+btnrevoke+btngantimfa+btnactivequicksign;
                                }else{
                                    btnaction  = btncheckstatus+btnrevoke+btngantimfa; 
                                }
                            }
                        }
                    }

                    if(result[i].CERTIFICATE==="3" && result[i].REVOKE_ID!=null){
                        statususer = "<td><div class='badge badge-light-danger fw-bolder'>Pengajuan revoke account tilaka</div><div class='small'>Silakan Melakukan face recognition / Liveness</div></td>";
                        btnaction  = btnapprevoke;
                    }

                    if(result[i].CERTIFICATE==="4" && result[i].ISSUE_ID===null){
                        statususer = "<td><div class='badge badge-light-danger fw-bolder'>Pengajuan Sertifikat Di Tolak Verifikator</div><div class='badge badge-light-info fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Silakan Melakukan Re Registration</div></td>";
                        btnaction  = btnedit+btnpengajuan;
                    }

                    if(result[i].CERTIFICATE==="4" && result[i].ISSUE_ID!=null){
                        statususer = "<td><div class='badge badge-light-danger fw-bolder'>Pengajuan Sertifikat Di Tolak Verifikator</div><br><div class='badge badge-light-info fw-bolder'>"+(result[i].CERTIFICATE_INFO ? result[i].CERTIFICATE_INFO : "")+"</div><div class='small'>Silakan Melakukan Re Registration</div></td>";
                        btnaction  = btnreenroll;
                    }

                    tableresult +="<tr>";
                        tableresult +="<td class='d-flex align-items-center'>";
                                tableresult +="<div class='symbol symbol-circle symbol-50px overflow-hidden me-3'>";
                                    tableresult +="<a href='#'>";
                                        if(result[i].IMAGE_PROFILE==="N"){
                                            tableresult +="<div class='symbol-label fs-3 bg-light-"+randomColor+" text-"+randomColor+"'>"+result[i].initial+"</div>";
                                        }else{
                                            tableresult +="<div class='symbol-label'>";
                                            tableresult +="<img src='"+url+"assets/images/avatars/"+result[i].USER_ID+".jpeg' alt='"+result[i].NAME+"' class='w-100'>";
                                            tableresult +="</div>";
                                        }
                                    tableresult +="</a>";
                                tableresult +="</div>";
                                tableresult +="<div class='d-flex flex-column'>";
                                    tableresult +="<div class='text-gray-800 mb-1'>"+result[i].NAME+"</div>";
                                    tableresult +="<span>"+(result[i].EMAIL ? result[i].EMAIL : "-")+"</span>";
                                tableresult +="</div>";
                        tableresult +="</td>";
                        tableresult += "<td><div>"+(result[i].NIK ? result[i].NIK : "")+"</div><div>" + (result[i].IDENTITY_NO ? result[i].IDENTITY_NO : "") + "</div></td>";
                        const tilakaName = $('<span>').text(result[i].USER_IDENTIFIER || '').html();
                        if (tilakaReady && tilakaName) {
                            tableresult += "<td><a class='text-hover-primary mb-1' "+getvariabel+" onclick='certificatestatus(this)' style='cursor: pointer;' title='Click For Certificate Status'>"+tilakaName+"</a></td>";
                        } else {
                            tableresult += "<td>"+tilakaName+"</td>";
                        }
                        tableresult += statususer;
                        if (!tilakaReady) {
                            if (!btnaction.includes(btnedit)) {
                                tableresult += "<td class='text-end'>–</td></tr>";
                                continue;
                            }
                            btnaction = btnedit;
                        }
                        tableresult +="<td class='text-end'>";
                            tableresult +="<div class='btn-group' role='group'>";
                                tableresult +="<button id='btnGroupDrop1' type='button' class='btn btn-light-primary dropdown-toggle btn-sm' data-bs-toggle='dropdown' aria-expanded='false'>Action</button>";
                                tableresult +="<div class='dropdown-menu' aria-labelledby='btnGroupDrop1'>";
                                    tableresult +=btnaction;                  
                                tableresult +="</div>";
                            tableresult +="</div>";
                        tableresult +="</td>";
                    tableresult +="</tr>";
                }
            }

            $("#resultmasterkaryawan").html(tableresult);
            filterdatakaryawan();
            toastr[data.responHead](data.responDesc, "INFORMATION");
        },
        complete: function () {

		},
        error: function(xhr, status, error) {
            Swal.fire({
                title            : "<h1 class='font-weight-bold' style='color:#234974;'>I'm Sorry</h1>",
                html             : "<b>"+error+"</b>",
                icon             : "error",
                confirmButtonText: "Please Try Again",
                buttonsStyling   : false,
                timerProgressBar : true,
                timer            : 5000,
                customClass      : {confirmButton: "btn btn-danger"},
                showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
            });
		}
    });
    return false;
};

$(document).on("submit", "#formedituser", function (e) {
	e.preventDefault();
	var data = new  FormData(this);
	$.ajax({
        url        : url+'index.php/tte/registrasi/edituser',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            toastr["info"]("Sending request...", "Please wait");
        },
		success: function (data) {
            if(data.responCode==="00"){
                toastr[data.responHead](data.responDesc, "INFORMATION");
                $('#modal-edituser').modal('hide');
            }else{
                Swal.fire({
                    title            : "<h1 class='font-weight-bold'>For Your Information</h1>",
                    html             : "<b>"+data.responDesc+"</b>",
                    icon             : data.responHead,
                    confirmButtonText: 'Please Try Again',
                    customClass      : {confirmButton: 'btn btn-danger'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
            }
			
		},
        complete: function () {
            
		},
        error: function(xhr, status, error) {
            Swal.fire({
                title            : "<h1 class='font-weight-bold'>I'm Sorry</h1>",
                html             : "<b>"+error+"</b>",
                icon             : "error",
                confirmButtonText: "Please Try Again",
                buttonsStyling   : false,
                timerProgressBar : true,
                timer            : 5000,
                customClass      : {confirmButton: "btn btn-danger"},
                showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
            });
		}
	});
    return false;
});

$(document).on("submit", "#formadduser", function (e) {
	e.preventDefault();
	var data = new  FormData(this);
	$.ajax({
        url        : url+'index.php/tte/registrasi/adduser',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            toastr["info"]("Sending request...", "Please wait");
        },
		success: function (data) {
            if(data.responCode==="00"){
                toastr[data.responHead](data.responDesc, "INFORMATION");
                $('#modal-adduser').modal('hide');
            }else{
                Swal.fire({
                    title            : "<h1 class='font-weight-bold'>For Your Information</h1>",
                    html             : "<b>"+data.responDesc+"</b>",
                    icon             : data.responHead,
                    confirmButtonText: 'Please Try Again',
                    customClass      : {confirmButton: 'btn btn-danger'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
            }
			
		},
        complete: function () {
            
		},
        error: function(xhr, status, error) {
            Swal.fire({
                title            : "<h1 class='font-weight-bold'>I'm Sorry</h1>",
                html             : "<b>"+error+"</b>",
                icon             : "error",
                confirmButtonText: "Please Try Again",
                buttonsStyling   : false,
                timerProgressBar : true,
                timer            : 5000,
                customClass      : {confirmButton: "btn btn-danger"},
                showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
            });
		}
	});
    return false;
});

$(document).on("submit", "#formregisteruser", function (e) {
	e.preventDefault();
	var data = new  FormData(this);
	$.ajax({
        url        : url+'index.php/tte/registrasi/registrasiuser',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
            $('#btnregistrasiusertilaka').prop('disabled', true);
        },
		success: function (data) {
			if(data.responCode==="00"){
                var result = data.responResult;
                if(result['success']){
                    window.location.href = tilakabaseurl + "personal-webview/guide?request_id="+result['data'][0]+"&redirect_url=" + url + "index.php/tte/registrasi";
                }else{
                    Swal.fire({
                        title            : "<h1 class='font-weight-bold' style='color:#234974;'>For Your Information</h1>",
                        html             : "<b>" + result.message + (result.data ? " " + result.data[0] : "") + "</b>",
                        icon             : "error",
                        confirmButtonText: "Please Try Again",
                        buttonsStyling   : false,
                        timerProgressBar : true,
                        timer            : 5000,
                        customClass      : { confirmButton: "btn btn-danger" },
                        showClass        : { popup: "animate__animated animate__fadeInUp animate__faster" },
                        hideClass        : { popup: "animate__animated animate__fadeOutDown animate__faster" }
                    });
                    
                }
            }else{
                Swal.fire({
                    title            : "<h1 class='font-weight-bold' style='color:#234974;'>For Your Information</h1>",
                    html             : "<b>"+data.responDesc+"</b>",
                    icon             : data.responHead,
                    confirmButtonText: "Please Try Again",
                    buttonsStyling   : false,
                    timerProgressBar : true,
                    timer            : 5000,
                    customClass      : {confirmButton: "btn btn-danger"},
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
            }

            datakaryawan();
		},
        complete: function () {
            $('#modal-registerusertilaka').modal('hide');
            $('#btnregistrasiusertilaka').prop('disabled', false);
		},
        error: function(xhr, status, error) {
            Swal.fire({
                title            : "<h1 class='font-weight-bold' style='color:#234974;'>I'm Sorry</h1>",
                html             : "<b>"+error+"</b>",
                icon             : "error",
                confirmButtonText: "Please Try Again",
                buttonsStyling   : false,
                timerProgressBar : true,
                timer            : 5000,
                customClass      : {confirmButton: "btn btn-danger"},
                showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
            });
		}
	});
    return false;
});

$(document).on("submit", "#formrevoke", function (e) {
	e.preventDefault();
	var data = new  FormData(this);
	$.ajax({
        url        : url+'index.php/tte/registrasi/revoke',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
            $('#btnrevoke').prop('disabled', true);
        },
		success: function (data) {
            var result        = data.responResult;
            if(result['success']){
                window.location.href = tilakabaseurl+"personal-webview/kyc/revoke?revoke_id="+result['data'][0]+"&redirect_url="+url+"index.php/tte/registrasi";
            }else{
                Swal.fire({
                    title            : "<h1 class='font-weight-bold' style='color:#234974;'>For Your Information</h1>",
                    html             : "<b>"+result['message']+"</b>",
                    icon             : "error",
                    confirmButtonText: 'Please Try Again',
                    customClass      : {confirmButton: 'btn btn-danger'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
            }
		},
        complete: function () {
            $('#modal-revoke').modal('hide');
            $('#btnrevoke').prop('disabled', false);
            datakaryawan();
		},
        error: function(xhr, status, error) {
            Swal.fire({
                title            : "<h1 class='font-weight-bold' style='color:#234974;'>I'm Sorry</h1>",
                html             : "<b>"+error+"</b>",
                icon             : "error",
                confirmButtonText: "Please Try Again",
                buttonsStyling   : false,
                timerProgressBar : true,
                timer            : 5000,
                customClass      : {confirmButton: "btn btn-danger"},
                showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
            });
		}
	});
    return false;
});

$(document).on("submit", "#formreenroll", function (e) {
	e.preventDefault();
	var data = new  FormData(this);
	$.ajax({
        url        : url+'index.php/tte/registrasi/reenroll',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            toastr.clear();
            toastr["info"]("Sending request...", "Please wait");
        },
		success: function (data) {
            var result        = data.responResult;

            if(data.responCode === "00"){
                if(result['success']){
                    window.location.href = tilakabaseurl+"personal-webview/kyc/re-enroll?issue_id="+result['data'][0]+"&redirect_url="+url+"index.php/tte/registrasi";
                }else{
                    Swal.fire({
                        title            : "<h1 class='font-weight-bold' style='color:#234974;'>For Your Information</h1>",
                        html             : "<b>"+result['message']+"</b>",
                        icon             : "error",
                        confirmButtonText: 'Please Try Again',
                        customClass      : {confirmButton: 'btn btn-danger'},
                        timerProgressBar : true,
                        timer            : 5000,
                        showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                        hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                    });
                }
            }else{
                Swal.fire({
                    title            : "<h1 class='font-weight-bold' style='color:#234974;'>For Your Information</h1>",
                    html             : "<b>"+data.responDesc+"</b>",
                    icon             : data.responHead,
                    confirmButtonText: 'Please Try Again',
                    customClass      : {confirmButton: 'btn btn-danger'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
            }
		},
        complete: function () {
            $('#modal-reenroll').modal('hide');
            datakaryawan();
		},
        error: function(xhr, status, error) {
            Swal.fire({
                title            : "<h1 class='font-weight-bold' style='color:#234974;'>I'm Sorry</h1>",
                html             : "<b>"+error+"</b>",
                icon             : "error",
                confirmButtonText: "Please Try Again",
                buttonsStyling   : false,
                timerProgressBar : true,
                timer            : 5000,
                customClass      : {confirmButton: "btn btn-danger"},
                showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
            });
		}
	});
    return false;
});
