FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
RUN printf "display_errors=Off\ndisplay_startup_errors=Off\nlog_errors=On\nerror_reporting=E_ALL\nexpose_php=Off\n" > /usr/local/etc/php/conf.d/sec.ini \
 && printf "ServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-available/security-custom.conf \
 && a2enconf security-custom
