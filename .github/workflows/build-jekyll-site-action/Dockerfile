FROM ruby:3.4-alpine@sha256:0660237f3c57561fc4b18f360caaa4ba00bc4dae5f1ccc23130b32c822af6ec9

RUN apk add --no-cache git build-base libffi-dev

RUN bundle version

COPY entrypoint.sh /

ENTRYPOINT ["/entrypoint.sh"]
