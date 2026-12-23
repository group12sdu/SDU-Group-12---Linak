#include <iostream>
#include <string>
extern "C"{
#include "./Network/example_http_client_util.h"
}

#include "RequestInitializer.h"
namespace sw = software;

#ifndef ROOM
#define ROOM "-"
#endif

#ifndef HOST
#define HOST "-"
#endif

#ifndef PORT
#define PORT 0
#endif

void sw::InitializeRequest(EXAMPLE_HTTP_REQUEST_T& request, std::string& url_storage, const std::string& name, const std::string& room) {
    request.hostname = HOST;
    request.port = PORT;

    url_storage = "/api/rooms/preset?room_id=" + room + "&preset=" + name;
    std::cout << url_storage << ' ' <<  url_storage.length() << ' ' << url_storage.size() << '\n';
    request.url = url_storage.c_str();
}