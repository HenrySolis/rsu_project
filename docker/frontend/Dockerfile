FROM nginx:alpine

COPY docker/frontend/nginx.conf /etc/nginx/conf.d/default.conf

WORKDIR /var/www/html

COPY public /var/www/html/public

EXPOSE 80
