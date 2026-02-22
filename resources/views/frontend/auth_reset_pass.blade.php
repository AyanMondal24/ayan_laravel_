<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        #response {
            text-align: center;

        }

        .error-msg {
            color: red;
            font-size: 16px;
            font-weight: bold;
        }

        .success-msg {
            color: green;
            font-size: 16px;
            font-weight: bold;
        }

        .error {
            display: block;
            color: red;
            font-size: 14px;
            text-align: left !important;
            margin-top: 4px;
        }
    </style>
</head>

<body class="bg-light">

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow">
                    <div class="card-header text-center">
                        <h4>Reset Password</h4>
                    </div>

                    <div class="card-body">

                        <form method="post" id="reset-pass-submit">
                            @csrf
                            <!-- Token from URL -->
                            <input type="hidden" name="token" value="{{htmlspecialchars($token)}}">
                            <input type="hidden" name="id" value="{{htmlspecialchars($id)}}">

                            <div class="mb-3 validation">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control" id="password" autocomplete="new-password" required>
                                <span class="error"></span>
                            </div>

                            <div class="mb-3 validation">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="password_confirmation" class="form-control" id="confirm_password" required>
                                <span class="error"> </span>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Reset Password
                            </button>

                        </form>
                        <div id="response"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        $("#reset-pass-submit").on('submit', function(e) {
            e.preventDefault();

            $.ajax({
                url: "{{route('reset-password-submit')}}",
                type: "POST",
                data: $(this).serialize(),
                dataType: "JSON",
                success: function(response) {
                    if (response.status === 'success') {
                        $("#response").addClass('success-msg').removeClass('error-msg').html(response.message).fadeIn().delay(4000).fadeOut(200);
                        setTimeout(function() {
                            window.location.href = response.redirect; // change URL
                        }, 2000);
                    } else if (response.validation === 'error') {
                        $.each(response.errors, function(field, message) {
                            $(`[name="${field}"]`)
                                .closest('.validation')
                                .find('span.error')
                                .html(message);
                        });
                    } else {
                        $("#response").addClass('error-msg').removeClass('success-msg').html(response.message).fadeIn(200).delay(4000).fadeOut(200);
                    }
                },
                error: function() {
                    $("#response").addClass('error-msg').removeClass('success-msg').html('Something wrong!').fadeIn(200).delay(10000).fadeOut(200);
                }
            });
        });
    });
</script>
