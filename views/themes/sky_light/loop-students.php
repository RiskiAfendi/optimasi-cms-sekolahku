<script type="text/javascript">
    // [FIX CRITICAL] Gunakan 'load' event listener native JS
    // Ini memaksa script menunggu sampai frontend.min.js (jQuery) di footer selesai dimuat
    window.addEventListener('load', function() {
        
        console.log("Window loaded. Memulai script direktori...");

        $(document).ready(function () {
            // [FIX LIGHTHOUSE & UX] AUTO-LOAD DATA SISWA
            var classDropdown = $('#class_group_id');
            var academicDropdown = $('#academic_year_id');
            
            // ---------------------------------------------------------
            // 1. LOGIKA AUTO-SELECT
            // ---------------------------------------------------------
            var currentVal = classDropdown.val();
            // Cek jika kosong atau '0' (Pilih Kelas)
            if (!currentVal || currentVal == '0' || currentVal == '') {
                var foundValue = null;
                $('#class_group_id option').each(function() {
                    // Cari value pertama yang valid
                    if ($(this).val() !== '' && $(this).val() !== '0') {
                        foundValue = $(this).val();
                        return false; 
                    }
                });

                if (foundValue) {
                    classDropdown.val(foundValue).trigger('change');
                }
            }

            // ---------------------------------------------------------
            // 2. LOGIKA AUTO-LOAD
            // ---------------------------------------------------------
            setTimeout(function() {
                var acId = academicDropdown.val();
                var clId = classDropdown.val();

                if (acId && clId && acId != '0' && clId != '0') {
                    get_students();
                } else {
                    console.warn("Data belum lengkap untuk auto-load.");
                    if ($('#class_group_id option').length <= 1) {
                        $(".student-directory").html('<div class="col-12"><div class="alert alert-warning text-center">Data Kelas Belum Tersedia.</div></div>');
                    }
                }
            }, 500); 
        });
    });

    // Fungsi helper dipanggil setelah jQuery siap
    function get_values() {
        // Pastikan jQuery ada sebelum dipakai
        if (typeof $ === 'undefined') return {};
        return {
            academic_year_id: $('#academic_year_id').val(),
            class_group_id: $('#class_group_id').val()
        };
    }

    function get_students() {
        // Cek keamanan jQuery
        if (typeof $ === 'undefined') {
            console.error("jQuery belum dimuat!");
            return;
        }

        var values = get_values();
        // Pastikan URL ini sesuai dengan NAMA FILE CONTROLLER (Tanpa 's' atau Dengan 's')
        // Berdasarkan diskusi: 'student_directory' (Tunggal)
        var urlTarget = _BASE_URL + 'public/student_directory/get_students';

        if (values['academic_year_id'] && values['class_group_id']) {
            _H.Loading(true);
            
            $.ajax({
                url: urlTarget,
                type: 'POST',
                data: values,
                success: function(response) {
                    _H.Loading(false);
                    var res = (typeof response === 'object') ? response : _H.StrToObject(response);

                    if (res.status === 'error') {
                         $(".student-directory").html('<div class="col-12"><div class="alert alert-danger">' + res.message + '</div></div>');
                         return;
                    }

                    var rows = res.rows;
                    var str = '';
                    
                    if (!rows || rows.length === 0) {
                        str = '<div class="col-12"><div class="alert alert-info text-center">Data siswa tidak ditemukan di kelas ini.</div></div>';
                    } else {
                        for (var z in rows) {
                            var row = rows[z];
                            var fullName = row.full_name.replace(/"/g, '&quot;'); 

                            str += '<div class="col-md-6 mb-4">';
                            str += '<div class="card h-100 border border-secondary rounded-0" role="region" aria-label="Informasi siswa ' + fullName + '">';
                            str += '<div class="row">';
                            str += '<div class="col-md-4">';
                            
                            // [OPTIMASI GAMBAR] WebP + Width/Height
                            var img = row.photo;
                            var webp = row.photo_webp || '';
                            
                            if (webp) {
                                str += '<picture>';
                                str += '<source srcset="' + webp + '" type="image/webp">';
                            }
                            str += '<img src="' + img + '" ';
                            str += 'class="card-img rounded-0 img-fluid p-2" ';
                            str += 'width="200" height="267" ';
                            str += 'alt="Foto siswa ' + fullName + '" ';
                            str += 'loading="lazy" decoding="async">';
                            if (webp) str += '</picture>';
                            
                            str += '</div>';
                            str += '<div class="col-md-8">';
                            str += '<div class="card-body pt-2 pb-2">';
                            str += '<dl class="row">';
                            str += '<dt class="col-sm-5">Nama Lengkap</dt><dd class="col-sm-7">' + row.full_name + '</dd>';
                            //str += '<dt class="col-sm-5">NIS</dt>';
                            //str += '<dd class="col-sm-7">' + row.identity_number + '</dd>';
                            str += '<dt class="col-sm-5">Jenis Kelamin</dt><dd class="col-sm-7">' + row.gender + '</dd>';
                            str += '<dt class="col-sm-5">Tempat Lahir</dt><dd class="col-sm-7">' + row.birth_place + '</dd>';
                            str += '<dt class="col-sm-5">Tanggal Lahir</dt><dd class="col-sm-7">' + row.birth_date + '</dd>';
                            str += '</dl>';
                            str += '</div></div></div></div></div>';
                        }
                    }
                    $(".student-directory").html(str);
                },
                error: function(xhr, status, error) {
                    _H.Loading(false);
                    console.error("AJAX Error:", xhr.responseText);
                    $(".student-directory").html('<div class="col-12"><div class="alert alert-danger text-center">Gagal memuat data (Error ' + xhr.status + ').<br>Pastikan nama file Controller <b>Student_directory.php</b> sudah benar (tanpa huruf S).</div></div>');
                }
            });
        }
    }
</script>

<div class="col-lg-12 col-md-12 col-sm-12">
    <h5 class="page-title mb-3"><?= strtoupper($page_title) ?></h5>
    
    <form onsubmit="return false;" class="mb-3">
        <div class="form-row align-items-center">
            <div class="col-auto my-1">
                <label class="mr-sm-2 sr-only" for="academic_year_id"><?= __session('_academic_year') ?></label>
                <?= form_dropdown('academic_year_id', $academic_years, __session('current_academic_year_id'), 'class="custom-select mr-sm-2 rounded-0 border border-secondary" id="academic_year_id"'); ?>
            </div>
            <div class="col-auto my-1">
                <label class="mr-sm-2 sr-only" for="class_group_id">Kelas</label>
                <?= form_dropdown('class_group_id', $class_groups, '', 'class="custom-select mr-sm-2 rounded-0 border border-secondary" id="class_group_id"'); ?>
            </div>
            <div class="col-auto my-1">
                <button type="button" onclick="get_students()" class="btn action-button rounded-0"
                    aria-label="Cari data siswa">
                    <i class="fa fa-search" aria-hidden="true"></i> CARI
                </button>
            </div>
        </div>
    </form>

    <div class="row student-directory" style="min-height: 800px; align-content: flex-start;">
        </div>
</div>
