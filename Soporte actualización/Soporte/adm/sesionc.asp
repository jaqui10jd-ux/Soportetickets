<%@LANGUAGE="VBSCRIPT" CODEPAGE="65001" %>
<!DOCTYPE html>
<html lang="en">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>Login</title>
</head>
<body>
<%
session("id_emp")=-1
session.abandon
response.redirect "../login.asp"
%>
</body>
</html>
