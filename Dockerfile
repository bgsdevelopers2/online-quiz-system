FROM php:8.2-apache

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Configure PHP for legacy compatibility & clean output buffering
RUN { \
    echo "output_buffering = 4096"; \
    echo "display_errors = Off"; \
    echo "log_errors = On"; \
    echo "error_reporting = E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING"; \
} > /usr/local/etc/php/conf.d/app.ini

# Copy application files into Apache web root
COPY oq/ /var/www/html/

# Ensure proper permissions
RUN chown -R www-data:www-data /var/www/html

# Render injects $PORT at runtime; bind Apache to $PORT (default 8080)
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
